#!/bin/sh
# Prepara la tienda local. Se puede repetir sin perder datos.
set -e

wpw() { su -s /bin/sh www-data -c 'exec wp "$0" "$@"' -- "$@"; }

# Al montar carpetas dentro del volumen, Docker crea las intermedias como root.
mkdir -p wp-content/upgrade wp-content/uploads
chown www-data:www-data wp-content wp-content/plugins wp-content/upgrade wp-content/uploads

wpw core is-installed || wpw core install \
	--url="http://localhost:$PUERTO" --title=conector-productos \
	--admin_user="$ADMIN_USUARIO" --admin_password="$ADMIN_CLAVE" \
	--admin_email=admin@example.test --skip-email

wpw plugin is-installed woocommerce || wpw plugin install woocommerce --version=11.4.1
wpw plugin activate woocommerce conector-productos
wpw option update woocommerce_coming_soon no
wpw rewrite structure '/%postname%/'

echo "Tienda lista en http://localhost:$PUERTO"
