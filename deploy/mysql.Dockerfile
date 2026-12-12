FROM mysql:8.4
COPY schema.sql /tmp/fixzy-schema.sql
RUN sed -e '/^-- Insert Default Admin/,/^-- Insert Sample Categories/{ /^-- Insert Sample Categories/!d; }' \
        /tmp/fixzy-schema.sql > /docker-entrypoint-initdb.d/01-fixzy.sql \
    && sed -i '/^INSERT INTO users /,/;[[:space:]]*$/d; /^INSERT INTO workers /,/;[[:space:]]*$/d' /docker-entrypoint-initdb.d/01-fixzy.sql \
    && rm /tmp/fixzy-schema.sql
