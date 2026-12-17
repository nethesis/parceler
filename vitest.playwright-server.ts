import { execFileSync } from 'node:child_process';
import { createRequire } from 'node:module';
import { connect } from 'node:net';

import type { TestProject } from 'vite-plus/test/node';

const PLAYWRIGHT_VERSION: string = createRequire(import.meta.url)(
    'playwright/package.json',
).version;

function isServerUp(port: number): Promise<boolean> {
    return new Promise((resolve) => {
        const socket = connect(port, '127.0.0.1');
        socket.once('connect', () => {
            socket.end();
            resolve(true);
        });
        socket.once('error', () => resolve(false));
    });
}

/** Runs Chromium in the Playwright image of the installed version, so screenshots render the same everywhere */
export async function setup(project: TestProject) {
    const { connectOptions } = project.config.browser.provider!.options as {
        connectOptions: { wsEndpoint: string };
    };
    const port = Number(new URL(connectOptions.wsEndpoint).port);
    const container = `parceler-playwright-${process.pid}`;

    execFileSync('docker', [
        'run',
        '--detach',
        '--rm',
        '--init',
        '--network=host',
        `--name=${container}`,
        '--user=pwuser',
        '--workdir=/home/pwuser',
        `mcr.microsoft.com/playwright:v${PLAYWRIGHT_VERSION}-noble`,
        'npx',
        '--yes',
        `playwright@${PLAYWRIGHT_VERSION}`,
        'run-server',
        `--port=${port}`,
        '--host=127.0.0.1',
    ]);

    const deadline = Date.now() + 60_000;
    while (!(await isServerUp(port))) {
        if (Date.now() > deadline) {
            execFileSync('docker', ['stop', container]);
            throw new Error('Playwright server did not start within 60s');
        }
        await new Promise((resolve) => setTimeout(resolve, 500));
    }

    return () => {
        execFileSync('docker', ['stop', container]);
    };
}
