# Space Delivery

Repo management for Nethsecurity installations.

Something went wrong with some packages? Go straight to
the [broken release section](#when-a-release-breaks-something). :rocket:

## Application Structure

The application is structured as follows:

- `nginx`: Nginx frontend that handles the http requests, proxies them to the php application and serves the snapshot
  files.
- `php`: Main application that handles the logic and dispatches the jobs.
- `scheduler`: Scheduler that handles cron jobs for the php application.
- `worker`: Worker that handles the jobs dispatched by the php application.
- `redis`: Redis instance for cache.

Snapshots are stored in `storage/app/private/snapshots`, a local shared storage is mandatory: `php`, `scheduler` and
`worker` share the `sqlite` database, and `nginx` reads the snapshot files.

## Renovate Configuration

Renovate is configured to run and auto-merge minor release of the software in this repo. A lockfile maintenance is being made once a month. Security PRs are opened and closed by Renovate and they ignore every scheduling provided.

## Application Behavior

Repositories are mirrored from the public bucket the packages are published to. A pull lists the bucket, and only when
something changed it creates a new local snapshot, copying the unchanged files from the previous one. Every new snapshot
becomes a release, which reaches the machines gradually (see [Releases](#releases)).

Base file request:

```mermaid
sequenceDiagram
    client ->> nginx: Request file
    opt no credentials
        nginx ->> client: 401 Unauthorized
    end
    nginx ->> php: Request file
    php ->> redis: Check authorization cache
    alt cache miss
        php ->> my: Ask for authorization
        my ->> php: 
        php ->> redis: Save authorization status
    end
    opt not authorized
        php ->> client: 401 Unauthorized
    end
    php ->> redis: Get the current release of the repository
    php ->> php: Pick the snapshot for the machine ticket
    alt file in the snapshot
        php ->> nginx: X-Accel-Redirect
        nginx ->> client: File
    else file not mirrored
        php ->> client: Redirect to the public CDN
    end
    opt enterprise authorization older than a day
        php ->> my: Ask for authorization again, after the response
        php ->> redis: Save authorization status
    end
```

Enterprise authorizations are cached for 2 to 3 days and asked again in the background once older than a day, so a
machine that downloads every night never waits for My. Community ones are cached until the subscription ends.

Job dispatch sequence:

```mermaid
sequenceDiagram
    participant php
    participant scheduler
    participant database
    
    scheduler ->> database: Dispatch job
    php ->> database: Dispatch job
    database ->> worker: Loads job
    worker ->> worker: Run job
    worker ->> database: Clear job
```

## Development Setup

### Prerequisites

- [Docker](https://docs.docker.com/engine/)
- [Docker Compose](https://docs.docker.com/compose/)

`Podman` and `Podman Compose` can be used as an alternative to Docker and Docker Compose, however no deep testing has
been done with these tools.

### Environment

Copy the `.env.example` file to `.env` and edit the entries as needed.

Most of the environment variables are self-explanatory, and there's no need to change their defaults unless explicitly
told so.
However, there are a few that you might want to change:

- `APP_TIMEZONE`: The timezone to use for the app. Even if the container inherits the host's timezone, it's recommended
  to set this value to avoid any issues. Pulls run at midnight, releases step forward at 02:00 and snapshots are pruned
  at 23:00 of this timezone.
- `UID`: The user ID for the development environment, set this before running any other command, if this value changes
  you will need to run the command under [Build images](#build-images) again.
- `GID`: The group ID for the development environment, set this before running any other command, if this value changes
  you will need to run the command under [Build images](#build-images) again. `nginx` joins this group to read the
  snapshots.

The public bucket defaults to the NethSecurity one, it can be changed with `UPSTREAM_BUCKET`, `UPSTREAM_ENDPOINT`,
`UPSTREAM_REGION` and `UPSTREAM_URL` (the public address files not mirrored are redirected to).

### Build images

To build the development images, you just run the following command:

```bash
docker compose build
```

### Setup development environment

Now we just miss a few steps that will need to be run **only once**:

```bash
docker compose run --rm php php artisan key:generate
```

### Running the development server

You're almost there! Run the following command to start up all the needed services:

```bash
docker compose up
```

You can find the app running at `http://localhost:8080`.

### Running commands

To run any commands inside the development environment, you need to get to the shell using:

```bash
docker compose exec php bash
```

### Running tests

Software is being tested using PestPHP. To run the tests, you can use the provided command inside the development
environment:

```bash
php artisan test
```

## Build

### Prerequisites

- [Docker Bake](https://docs.docker.com/build/bake/)

### Build the production image

GitHub Actions takes care of the deployment of the images to the registry, however if you want to build the production
image yourself, follow the instructions below.

```bash
docker buildx bake -f docker-bake.hcl production
```

You will find the images tagged as `ghcr.io/nethesis/parceler-*:latest`.

## Production

The same services used for development are used for production, it's advised to use a reverse proxy to handle the SSL
termination and load balancing.

### Parceler Configuration

The parceler service is being configured through an environment file, you can find the example in `.env.prod.example`.
While most values are self-explanatory, there are a few that you need to manually set:

- `APP_KEY`: The application key, you can generate one using the development environment
  using `php artisan key:generate --show`.
- `APP_URL`: The full URL where the application is reached from, while most of the functionalities will work with a
  wrong value, the url generation is based off this value.

### Container Configuration

Now that parceler is out the way, there's additional configuration needed for the containers to run properly, here's
container-specific configuration:

`nginx` needs variables to wait for the `php` container to be ready before starting, you can set the following:

- `FPM_HOST`: The host where the php-fpm service is running
- `FPM_PORT`: The port where the php-fpm service is running

`nginx` also needs the storage volume mounted read-only on `/var/www/html/storage`, and its image built with the `GID`
of the php `www-data` group (`82`, the default), to serve the snapshots.

`worker` and `scheduler` need the variables to wait for the `php` container to be ready (and hence prepped the
environment):

- `PHP_HOST`: The host where the php-fpm service is running
- `PHP_PORT`: The port where the php-fpm service is running

### Persistent data

The sqlite database and the snapshots are stored in `/var/www/html/storage` (for `php`, `worker` and `scheduler`
containers), you need to make sure that this directory is persistent across restarts. Plan for about four full copies
of a repository during a rollout: the complete, rolling and waiting snapshots, plus the ones waiting to be pruned.

### First deploy

An example of a deployment can be found under the `deploy` directory, you can use the `deploy/docker-compose.yml` file
to deploy the full stack. And replicate the same structure in your server.

## Usage

### Maintenance mode

To avoid any issues with the files served by the service, if you are operating with the files, you can put the service
in maintenance mode. This will prevent any new requests from being processed and will return a 503 status code. Be aware
that even cron jobs and queues will stop working; to force queues, you can [resort to this command](https://laravel.com/docs/11.x/queues#maintenance-mode-queues).
To enable maintenance mode, you can use the following command:

```bash
php artisan down
```

To disable the maintenance mode, you can use the following command:

```bash
php artisan up
```

Additional configuration can be provided to the application, such as automatic redirects or have a token that allows the
access. Additional configuration can be found
in [documentation](https://laravel.com/docs/11.x/configuration#maintenance-mode).

### Repositories

Repositories are configured in `config/repositories.php`, the key is the name used in the download URL
`repository/{community|enterprise}/{repository}/{path}`:

- `upstream_prefix`: directory of the repository in the public bucket, e.g. `stable`.
- `keep_versions`: how many of the highest semver directories are mirrored, the files at the root (such as
  `latest_release`) are always mirrored. Anything else is redirected to the public CDN.
- `exclude_versions`: directories that are never mirrored, even if they're semver.
- `rollout.steps`: percentage of machines that get a new release on each rollout night, the last one must be `100`.
- `rollout.nights`: weekdays a release steps forward, at 02:00.

### Pulling

Repositories are pulled every day at midnight. To pull a repository now:

```bash
php artisan repository:pull {repository}
```

A pull that finds nothing changed in the bucket does nothing. A pull already queued or running for the same repository
makes another request a no-op, a failed pull is retried 3 times.

### Releases

A repository has at most three releases being used:

- **complete**: the last release that reached every machine.
- **rolling**: the release reaching the machines step by step, it can be held.
- **waiting**: the newest snapshot, waiting for the rolling release to complete.

Every new snapshot becomes the waiting release, a newer one takes its place while it waits. On a rollout night, when
nothing is rolling or held, the waiting release starts at the first step, then moves one step each rollout night until
it completes at 100%.

Every machine gets a ticket from 0 to 99 for each release, picked from its system id and the release. A machine gets the
rolling release when its ticket is below the release percentage, otherwise it gets the complete one.

The very first release of a repository reaches every machine at once.

To see the complete, rolling and waiting snapshots of each repository:

```bash
php artisan release:status
```

To stop the rolling release from moving forward, and let it move again:

```bash
php artisan release:hold {repository}
php artisan release:resume {repository}
```

To move the rolling release forward without waiting for the nights, to the given percentage or to every machine:

```bash
php artisan release:push {repository} {percentage=100}
```

To give a machine the same ticket on every release, `0` to get releases first, `99` to get them last, or to clear it:

```bash
php artisan release:ticket {system_id} {ticket}
php artisan release:ticket {system_id}
```

Snapshots older than the complete one, or left without a release, are pruned every night at 23:00: the first night
they're marked as unreachable, the next one their files are deleted. The newest snapshot is always kept.

### When a release breaks something

- **The rolling release needs a fix**:
  [Hold it](#releases) to stop more machines from getting it, then publish the fix in the bucket: the next pull makes it
  the waiting release. To pick the fix sooner, [pull the repository](#pulling) by hand. Then put the fix on the rolling
  release, which starts again from the first step, reaching the same machines first:

  ```bash
  php artisan release:override {repository}
  ```

  Beware, the override resumes a held release, and the machines above the first step go back to the complete release
  until the steps reach them again.

- **The rolling release must not reach anyone else, including those who got it**:
  Roll it back, every machine gets the complete release again. The waiting release, if any, starts on the next rollout
  night.

  ```bash
  php artisan release:rollback {repository}
  ```

A complete release can't be rolled back: publish the fix in the bucket, it rolls out as a new release.

## FAQ

### How do I know when the latest pull happened?

`release:status` shows the snapshots being used, their name is the time of the pull. The `worker` container logs show
every pull, including the ones that found nothing changed.
