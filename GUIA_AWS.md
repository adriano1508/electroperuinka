# Guia de despliegue AWS para ElectroPeruInka

## 1. Crear instancia EC2

1. Entrar a AWS EC2.
2. Crear una instancia con Debian 13.
3. Elegir una llave SSH.
4. Usar un tipo de instancia academico, por ejemplo `t3.micro`.

## 2. Configurar Security Groups

Abrir solo estos puertos:

- `22` para SSH.
- `80` para HTTP.
- `443` para HTTPS.

## 3. Instalar Apache, PHP y MariaDB

```bash
sudo apt update
sudo apt install apache2 mariadb-server php php-mysql php-mbstring php-gd php-curl unzip -y
sudo systemctl enable apache2 mariadb
sudo systemctl start apache2 mariadb
```

## 4. Configurar MariaDB

```bash
sudo mysql_secure_installation
sudo mysql -u root -p
```

Dentro de MariaDB:

```sql
CREATE DATABASE electroperuinka CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'electro_user'@'localhost' IDENTIFIED BY 'CAMBIAR_PASSWORD_SEGURO';
GRANT ALL PRIVILEGES ON electroperuinka.* TO 'electro_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

Importar la base:

```bash
mysql -u electro_user -p electroperuinka < database/electroperuinka.sql
```

## 5. Subir el proyecto

Copiar la carpeta del proyecto a:

```bash
/var/www/electroperuinka
```

Dar permisos:

```bash
sudo chown -R www-data:www-data /var/www/electroperuinka
sudo chmod -R 755 /var/www/electroperuinka
sudo chmod -R 775 /var/www/electroperuinka/assets/img/productos
```

Editar `config/database.php` con el usuario y contrasena creados.

## 6. Configurar Apache

Crear el virtual host:

```bash
sudo nano /etc/apache2/sites-available/electroperuinka.conf
```

Contenido:

```apache
<VirtualHost *:80>
    ServerName electroperuinka.com
    DocumentRoot /var/www/electroperuinka

    <Directory /var/www/electroperuinka>
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/electroperuinka_error.log
    CustomLog ${APACHE_LOG_DIR}/electroperuinka_access.log combined
</VirtualHost>
```

Activar el sitio:

```bash
sudo a2ensite electroperuinka.conf
sudo a2enmod rewrite
sudo systemctl reload apache2
```

## 7. Configurar firewall

```bash
sudo ufw allow OpenSSH
sudo ufw allow 'Apache Full'
sudo ufw enable
```

## 8. Configurar dominio

1. En el proveedor del dominio, crear un registro `A`.
2. Apuntar el dominio a la IP publica de EC2.
3. Esperar propagacion DNS.

## 9. Configurar SSL HTTPS

```bash
sudo apt install certbot python3-certbot-apache -y
sudo certbot --apache -d electroperuinka.com
```

## 10. Verificacion final

- Entrar a `https://electroperuinka.com`.
- Importar `database/electroperuinka.sql`.
- Registrar un administrador usando la contrasena empresarial `123456789`.
- Validar catalogo, carrito, checkout, pedidos y panel administrativo.
