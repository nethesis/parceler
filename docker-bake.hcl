target "assets" {
    dockerfile = "containers/assets/Dockerfile"
    context    = "."
    cache-from = [
        "type=gha,scope=assets"
    ]
    cache-to   = [
        "type=gha,mode=max,scope=assets"
    ]
}

target "php" {
    dockerfile = "containers/php/Dockerfile"
    context    = "."
    contexts   = {
        assets = "target:assets"
    }
    target     = "production"
    tags       = [
        "ghcr.io/nethesis/parceler-php:latest"
    ]
    cache-from = [
        "type=gha,scope=php"
    ]
    cache-to   = [
        "type=gha,mode=max,scope=php"
    ]
}

target "nginx" {
    dockerfile = "containers/nginx/Dockerfile"
    context    = "."
    contexts   = {
        assets = "target:assets"
    }
    target     = "production"
    tags       = [
        "ghcr.io/nethesis/parceler-nginx:latest"
    ]
    cache-from = [
        "type=gha,scope=nginx"
    ]
    cache-to   = [
        "type=gha,mode=max,scope=nginx"
    ]
}

group "production" {
    targets = ["php", "nginx"]
}
