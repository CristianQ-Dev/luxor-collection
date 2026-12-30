-- Tablas y datos de simulador de pagos

CREATE TABLE IF NOT EXISTS clientes_saldo (
    usuario_id INT PRIMARY KEY,
    saldo DECIMAL(12,2) NOT NULL DEFAULT 0,
    actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS pagos_simulados (
    id INT PRIMARY KEY AUTO_INCREMENT,
    usuario_id INT NOT NULL,
    metodo VARCHAR(20) NOT NULL,
    total DECIMAL(12,2) NOT NULL,
    estado VARCHAR(20) NOT NULL,
    detalle_json TEXT,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Usuarios demo (si no existen)
INSERT IGNORE INTO usuarios (email, nombre, contrasena, password_hash, rol, activo)
VALUES
('cliente1@luxor.com', 'Cliente Demo 1', 'Password123!', '$2y$10$nRxLKQ6qVUy76NA0XoR/duBk89mE7eDRHdPqPwyXI6gu8E9OWmPtG', 'cliente', 1),
('cliente2@luxor.com', 'Cliente Demo 2', 'Password123!', '$2y$10$nRxLKQ6qVUy76NA0XoR/duBk89mE7eDRHdPqPwyXI6gu8E9OWmPtG', 'cliente', 1),
('cliente3@luxor.com', 'Cliente Demo 3', 'Password123!', '$2y$10$nRxLKQ6qVUy76NA0XoR/duBk89mE7eDRHdPqPwyXI6gu8E9OWmPtG', 'cliente', 1);

-- Saldos demo para todos los clientes
INSERT IGNORE INTO clientes_saldo (usuario_id, saldo)
SELECT id, 50000000 FROM usuarios WHERE rol = 'cliente';
