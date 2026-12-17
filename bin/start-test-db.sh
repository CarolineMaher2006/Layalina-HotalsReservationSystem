#!/bin/bash
# Dev helper used for sandbox testing: starts a local MariaDB and loads schema + seed.
mkdir -p /run/mysqld && chown mysql:mysql /run/mysqld
[ -d /var/lib/mysql/mysql ] || mariadb-install-db --user=mysql >/dev/null 2>&1
(mysqld_safe --user=mysql --skip-grant-tables=0 >/tmp/mysqld.log 2>&1 &)
for i in $(seq 1 30); do mysqladmin ping --silent 2>/dev/null && break; sleep 1; done
mysql -e "CREATE DATABASE IF NOT EXISTS layalina CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; ALTER USER 'root'@'localhost' IDENTIFIED VIA mysql_native_password USING PASSWORD(''); FLUSH PRIVILEGES;"
mysql layalina < database/schema.sql && mysql --max_allowed_packet=64M layalina < database/seed.sql && echo DB READY
