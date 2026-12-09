-- Agrega la columna marca a una tabla productos que ya existe
-- (base local y base del hosting). Los productos que ya estaban
-- registrados quedan con la marca 'Sin marca'.
-- En phpMyAdmin: seleccionar la base y ejecutar este script una sola vez.

ALTER TABLE productos
  ADD COLUMN marca VARCHAR(40) NOT NULL DEFAULT 'Sin marca' AFTER nombre;
