FROM composer:2
RUN composer global require phpunit/phpunit:^10.5
WORKDIR /plugin
ENTRYPOINT ["/tmp/vendor/bin/phpunit", "--do-not-cache-result", "tests"]
