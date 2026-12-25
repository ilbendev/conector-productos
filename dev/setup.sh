#!/bin/sh
# Prepara la tienda local. Se puede repetir sin perder datos.
set -e

# En esta imagen «www-data» no tiene el mismo número que en la de Apache (33),
# así que se trabaja como root y al final se ajusta el propietario.
wpr() { wp --allow-root "$@"; }

wpr core is-installed || wpr core install \
	--url="http://localhost:$PUERTO" --title=conector-productos \
	--admin_user="$ADMIN_USUARIO" --admin_password="$ADMIN_CLAVE" \
	--admin_email=admin@example.test --skip-email

wpr plugin is-installed woocommerce || wpr plugin install woocommerce --version=11.4.1
wpr plugin activate woocommerce conector-productos
wpr option update woocommerce_coming_soon no
wpr rewrite structure '/%postname%/'

# Al montar carpetas dentro del volumen, Docker crea las intermedias como root.
mkdir -p wp-content/upgrade wp-content/uploads
chown 33:33 wp-content wp-content/plugins
chown -R 33:33 wp-content/upgrade wp-content/uploads wp-content/plugins/woocommerce

echo "Tienda lista en http://localhost:$PUERTO"
