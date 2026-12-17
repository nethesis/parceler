target "php" {
    dockerfile = "containers/Dockerfile"
    context    = "."
    target     = "php"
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
    dockerfile = "containers/Dockerfile"
    context    = "."
    target     = "nginx"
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
