SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `alertas_admin` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tipo` enum('stock_critico','discrepancia_recaudo','packaging_agotado') NOT NULL,
  `nivel` enum('info','warning','critical') DEFAULT 'warning',
  `titulo` varchar(255) NOT NULL,
  `descripcion` text NOT NULL,
  `datos_extra` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`datos_extra`)),
  `leida` tinyint(1) DEFAULT 0,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_leida` (`leida`),
  KEY `idx_tipo` (`tipo`),
  KEY `idx_nivel` (`nivel`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
INSERT INTO `alertas_admin` VALUES (1,'stock_critico','critical','⚠️ Stock crítico: estuche','El material \'estuche\' tiene 3 unidades disponibles. Mínimo requerido: 5. Sugerencia: Reordenar 12 unidades.','{\"material\":\"estuche\",\"stock_actual\":3,\"stock_minimo\":5,\"sugerencia_reorden\":12}',1,'2026-05-05 06:02:58'),(2,'stock_critico','warning','⚠️ Stock crítico: estuche_premium','El material \'estuche_premium\' tiene 8 unidades disponibles. Mínimo requerido: 5. Sugerencia: Reordenar 7 unidades.','{\"material\":\"estuche_premium\",\"stock_actual\":8,\"stock_minimo\":5,\"sugerencia_reorden\":7}',0,'2026-05-05 06:02:58'),(3,'stock_critico','critical','⚠️ Stock crítico: manual','El material \'manual\' tiene 1 unidades disponibles. Mínimo requerido: 5. Sugerencia: Reordenar 14 unidades.','{\"material\":\"manual\",\"stock_actual\":1,\"stock_minimo\":5,\"sugerencia_reorden\":14}',0,'2026-05-05 06:02:58');
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `auditoria` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `usuario_id` int(11) DEFAULT NULL,
  `accion` varchar(100) NOT NULL,
  `estado` varchar(50) NOT NULL,
  `detalles` text DEFAULT NULL,
  `ip` varchar(45) NOT NULL,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`,`fecha`),
  KEY `accion` (`accion`,`fecha`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `auditoria_cambios` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT 'ID ?nico del registro de auditor?a',
  `tabla_afectada` varchar(100) NOT NULL COMMENT 'Nombre de la tabla modificada (productos, usuarios, etc)',
  `registro_id` int(11) NOT NULL COMMENT 'ID del registro modificado en la tabla',
  `tipo_cambio` enum('INSERT','UPDATE','DELETE') NOT NULL COMMENT 'Tipo de operaci?n realizada',
  `datos_anteriores` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'Datos antes del cambio en formato JSON' CHECK (json_valid(`datos_anteriores`)),
  `datos_nuevos` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'Datos despu?s del cambio en formato JSON' CHECK (json_valid(`datos_nuevos`)),
  `usuario_id` int(11) DEFAULT NULL COMMENT 'ID del usuario que realiz? el cambio',
  `ip_address` varchar(45) DEFAULT NULL COMMENT 'Direcci?n IP del usuario (soporta IPv6)',
  `descripcion` text DEFAULT NULL COMMENT 'Descripci?n adicional del cambio',
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Fecha y hora exacta del cambio',
  `hash_integridad` varchar(64) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tabla_afectada` (`tabla_afectada`),
  KEY `idx_registro_id` (`registro_id`),
  KEY `idx_usuario_id` (`usuario_id`),
  KEY `idx_tipo_cambio` (`tipo_cambio`),
  KEY `idx_creado_en_audit` (`creado_en`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Registro de auditor?a: cambios en datos cr?ticos (INALTERABLE)';
/*!40101 SET character_set_client = @saved_cs_client */;
INSERT INTO `auditoria_cambios` VALUES (1,'productos',1,'INSERT',NULL,'{\"test\":\"Auditor\\u00eda funcionando\"}',NULL,'CLI',NULL,'2026-03-25 22:35:55','f8fb2dd34291e166e4e721d2a59ceab9bc91c528be53bf97db788acb36ca2357'),(2,'productos',1,'INSERT',NULL,'{\"test\":\"Auditor\\u00eda funcionando\"}',NULL,'CLI',NULL,'2026-03-25 22:36:08','f8fb2dd34291e166e4e721d2a59ceab9bc91c528be53bf97db788acb36ca2357'),(3,'productos',15,'UPDATE','{\"id\":15,\"sku\":\"PERFUME-CREED-001\",\"nombre\":\"Creed Aventus for Men\",\"descripcion\":\"Perfume concentrado con notas de pi\\u00f1a tropical y madera\",\"material\":\"Extracto de Perfume 100ml\",\"peso_neto\":\"110.00\",\"pureza\":\"100% Natural\",\"numero_serie\":\"CREED-AVENTUS-2026-001\",\"precio\":\"450.00\",\"stock\":10,\"categoria\":\"Perfumes\",\"creado_en\":\"2026-03-17 19:46:24\",\"actualizado_en\":\"2026-03-17 19:46:24\"}','{\"id\":15,\"sku\":\"PERFUME-CREED-001\",\"nombre\":\"Creed Aventus for Men - Actualizado\",\"descripcion\":\"Perfume actualizado con notas intensas\",\"material\":\"Extracto de Perfume 100ml\",\"peso_neto\":\"125.00\",\"pureza\":\"100% Natural\",\"numero_serie\":\"CREED-AVENTUS-2026-001\",\"precio\":\"500.00\",\"stock\":5,\"categoria\":\"Perfumes\",\"creado_en\":\"2026-03-17 19:46:24\",\"actualizado_en\":\"2026-03-25 20:08:58\"}',NULL,'CLI',NULL,'2026-03-26 01:08:58','2b5fbd49e1fe748f88ce519a621a7491f03f7248412ea0203f575702b559cae5'),(4,'productos',1,'INSERT',NULL,'{\"test\":\"Auditor\\u00eda funcionando\"}',NULL,'CLI',NULL,'2026-03-31 02:28:14','f8fb2dd34291e166e4e721d2a59ceab9bc91c528be53bf97db788acb36ca2357');
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `auditoria_precios` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tipo` varchar(50) NOT NULL,
  `proveedor` varchar(100) NOT NULL,
  `valor` decimal(12,4) NOT NULL,
  `exito` tinyint(1) DEFAULT 1,
  `fecha_consulta` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `tipo` (`tipo`,`proveedor`,`fecha_consulta`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bom_packaging` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `categoria` varchar(50) DEFAULT NULL,
  `insumo` varchar(50) DEFAULT NULL,
  `cantidad` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
INSERT INTO `bom_packaging` VALUES (1,'Anillos','estuche',1),(2,'Anillos','certificado',1),(3,'Relojes','estuche_premium',1),(4,'Relojes','manual',1);
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `checklist_calidad` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `orden_id` int(11) NOT NULL,
  `inspector_id` int(11) NOT NULL,
  `items_verificacion` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`items_verificacion`)),
  `comentarios` text DEFAULT NULL,
  `aprobado` tinyint(1) DEFAULT 0,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `orden_id` (`orden_id`),
  CONSTRAINT `checklist_calidad_ibfk_1` FOREIGN KEY (`orden_id`) REFERENCES `ordenes` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
INSERT INTO `checklist_calidad` VALUES (6,9,1,'{\"broches\":true,\"limpieza\":true,\"engaste\":true,\"sellado\":true}','Inspección completa con fotos de respaldo.',1,'2026-04-29 04:29:22'),(23,200,1,'{\"pulido\":true,\"limpieza\":true,\"engaste\":true,\"sellado\":true}','Inspección Luxor aprobada.',1,'2026-04-29 04:57:45');
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `checklist_fotos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `checklist_id` int(11) NOT NULL,
  `ruta_foto` varchar(255) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `checklist_id` (`checklist_id`),
  CONSTRAINT `checklist_fotos_ibfk_1` FOREIGN KEY (`checklist_id`) REFERENCES `checklist_calidad` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `clientes_saldo` (
  `usuario_id` int(11) NOT NULL,
  `saldo` decimal(12,2) NOT NULL DEFAULT 0.00,
  `actualizado_en` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`usuario_id`),
  CONSTRAINT `clientes_saldo_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cobertura_cod` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT 'ID ?nico de la ciudad',
  `ciudad` varchar(100) NOT NULL COMMENT 'Nombre de la ciudad',
  `departamento` varchar(100) NOT NULL COMMENT 'Departamento/Regi?n',
  `codigo_postal` varchar(10) DEFAULT NULL COMMENT 'C?digo postal',
  `permite_cod` tinyint(1) DEFAULT 1 COMMENT 'Permite COD (1=S?, 0=No)',
  `costo_cod` decimal(10,2) DEFAULT 0.00 COMMENT 'Costo adicional del COD',
  `activo` tinyint(1) DEFAULT 1 COMMENT 'Ciudad activa o desactivada',
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_ciudad_departamento` (`ciudad`,`departamento`),
  KEY `idx_permite_cod` (`permite_cod`),
  KEY `idx_activo` (`activo`),
  KEY `idx_ciudad` (`ciudad`),
  KEY `idx_departamento` (`departamento`)
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Cobertura COD - 20 ciudades principales de Colombia (HT-141, HT-142)';
/*!40101 SET character_set_client = @saved_cs_client */;
INSERT INTO `cobertura_cod` VALUES (1,'Bogotá','Cundinamarca','110111',1,5000.00,1,'2026-04-18 04:00:07'),(2,'Medellín','Antioquia','050001',1,5000.00,1,'2026-04-18 04:00:07'),(3,'Cali','Valle del Cauca','760001',1,4500.00,1,'2026-04-18 04:00:07'),(4,'Barranquilla','Atlántico','080001',1,4500.00,1,'2026-04-18 04:00:07'),(5,'Cartagena','Bolívar','130001',1,6000.00,1,'2026-04-18 04:00:07'),(6,'Santa Marta','Magdalena','470001',1,5500.00,1,'2026-04-18 04:00:07'),(7,'Cúcuta','Norte de Santander','540001',1,5000.00,1,'2026-04-18 04:00:07'),(8,'Bucaramanga','Santander','680001',1,4500.00,1,'2026-04-18 04:00:07'),(9,'Manizales','Caldas','170001',1,5000.00,1,'2026-04-18 04:00:07'),(10,'Pereira','Risaralda','660001',1,5000.00,1,'2026-04-18 04:00:07'),(11,'Armenia','Quindío','630001',1,5000.00,1,'2026-04-18 04:00:07'),(12,'Ibagué','Tolima','730001',1,4500.00,1,'2026-04-18 04:00:07'),(13,'Neiva','Huila','410001',1,5000.00,1,'2026-04-18 04:00:07'),(14,'Villavicencio','Meta','500001',1,5500.00,1,'2026-04-18 04:00:07'),(15,'Pasto','Nariño','520001',1,5500.00,1,'2026-04-18 04:00:07'),(16,'Popayán','Cauca','190001',1,5000.00,1,'2026-04-18 04:00:07'),(17,'Tunja','Boyacá','150001',1,4500.00,1,'2026-04-18 04:00:07'),(18,'Valledupar','Cesar','200001',1,5000.00,1,'2026-04-18 04:00:07'),(19,'Montería','Córdoba','230001',1,4500.00,1,'2026-04-18 04:00:07'),(20,'Sincelejo','Sucre','700001',1,4500.00,1,'2026-04-18 04:00:07');
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cola_notificaciones` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `destinatario` varchar(150) NOT NULL,
  `asunto` varchar(255) NOT NULL,
  `cuerpo_html` text NOT NULL,
  `estado` enum('pendiente','enviado','fallido') DEFAULT 'pendiente',
  `intentos` int(11) DEFAULT 0,
  `error_log` text DEFAULT NULL,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp(),
  `enviado_en` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
INSERT INTO `cola_notificaciones` VALUES (1,'cliente1@luxor.com','Actualización de Identidad - Orden #999','<div style=\"font-family: sans-serif; max-width: 600px; margin: auto; border: 1px solid #ddd; border-top: 4px solid #0056b3;\">\r\n    <div style=\"padding: 20px;\">\r\n        <h2 style=\"color: #1a1a1a;\">Estado de tu Verificación de Identidad (KYC)</h2>\r\n        <p>Hola <strong>Cliente</strong>,</p>\r\n        <p>El estado de tu verificación de identidad para la compra segura de la orden <strong>#999</strong> ha sido actualizado a:</p>\r\n        \r\n        <h3 style=\"color: #28a745;\">APROBADO</h3>\r\n        \r\n        <p>Tu documento es válido.</p>\r\n    </div>\r\n</div>','fallido',1,'SMTP Error: Could not authenticate.','2026-04-29 02:50:26',NULL),(2,'cliente1@luxor.com','Pago Confirmado - Orden #999','<div style=\"font-family: sans-serif; max-width: 600px; margin: auto; border: 1px solid #ddd; border-top: 4px solid #b8860b;\">\r\n    <div style=\"padding: 20px;\">\r\n        <h2 style=\"color: #1a1a1a;\">Actualización de Recaudo</h2>\r\n        <p>Hola <strong>Cliente</strong>,</p>\r\n        <p>Te informamos que el pago de tu orden <strong>#999</strong> ha sido confirmado por la transportadora Coordinadora.</p>\r\n        <p><strong>Monto Recaudado:</strong> $1,500,000.00</p>\r\n        <p>Gracias por confiar en LuxorCollection.</p>\r\n    </div>\r\n</div>','fallido',1,'SMTP Error: Could not authenticate.','2026-04-29 02:50:27',NULL),(3,'cliente1@luxor.com','ALERTA INVENTARIO: SKU-ORO-01','<div style=\"font-family: sans-serif; max-width: 600px; margin: auto; border: 1px solid #ddd; border-top: 4px solid #dc3545;\">\r\n    <div style=\"padding: 20px;\">\r\n        <h2 style=\"color: #dc3545;\">⚠️ Alerta de Inventario Crítico</h2>\r\n        <p>Atención Administrador,</p>\r\n        <p>El siguiente producto ha alcanzado su límite mínimo de inventario:</p>\r\n        <ul>\r\n            <li><strong>SKU:</strong> SKU-ORO-01</li>\r\n            <li><strong>Producto:</strong> Anillo Diamante</li>\r\n            <li><strong>Stock Actual:</strong> <span style=\"color: red; font-weight: bold;\">2</span> unidades</li>\r\n        </ul>\r\n        <p>Por favor, gestiona el reabastecimiento lo antes posible.</p>\r\n    </div>\r\n</div>','fallido',1,'SMTP Error: Could not authenticate.','2026-04-29 02:50:27',NULL),(4,'cliente1@luxor.com','Actualización de Identidad - Orden #999','<div style=\"font-family: sans-serif; max-width: 600px; margin: auto; border: 1px solid #ddd; border-top: 4px solid #0056b3;\">\r\n    <div style=\"padding: 20px;\">\r\n        <h2 style=\"color: #1a1a1a;\">Estado de tu Verificación de Identidad (KYC)</h2>\r\n        <p>Hola <strong>Cliente</strong>,</p>\r\n        <p>El estado de tu verificación de identidad para la compra segura de la orden <strong>#999</strong> ha sido actualizado a:</p>\r\n        \r\n        <h3 style=\"color: #28a745;\">APROBADO</h3>\r\n        \r\n        <p>Tu documento es válido.</p>\r\n    </div>\r\n</div>','fallido',1,'SMTP Error: Could not authenticate.','2026-04-29 02:53:04',NULL),(5,'cliente1@luxor.com','Pago Confirmado - Orden #999','<div style=\"font-family: sans-serif; max-width: 600px; margin: auto; border: 1px solid #ddd; border-top: 4px solid #b8860b;\">\r\n    <div style=\"padding: 20px;\">\r\n        <h2 style=\"color: #1a1a1a;\">Actualización de Recaudo</h2>\r\n        <p>Hola <strong>Cliente</strong>,</p>\r\n        <p>Te informamos que el pago de tu orden <strong>#999</strong> ha sido confirmado por la transportadora Coordinadora.</p>\r\n        <p><strong>Monto Recaudado:</strong> $1,500,000.00</p>\r\n        <p>Gracias por confiar en LuxorCollection.</p>\r\n    </div>\r\n</div>','fallido',1,'SMTP Error: Could not authenticate.','2026-04-29 02:53:04',NULL),(6,'cliente1@luxor.com','ALERTA INVENTARIO: SKU-ORO-01','<div style=\"font-family: sans-serif; max-width: 600px; margin: auto; border: 1px solid #ddd; border-top: 4px solid #dc3545;\">\r\n    <div style=\"padding: 20px;\">\r\n        <h2 style=\"color: #dc3545;\">⚠️ Alerta de Inventario Crítico</h2>\r\n        <p>Atención Administrador,</p>\r\n        <p>El siguiente producto ha alcanzado su límite mínimo de inventario:</p>\r\n        <ul>\r\n            <li><strong>SKU:</strong> SKU-ORO-01</li>\r\n            <li><strong>Producto:</strong> Anillo Diamante</li>\r\n            <li><strong>Stock Actual:</strong> <span style=\"color: red; font-weight: bold;\">2</span> unidades</li>\r\n        </ul>\r\n        <p>Por favor, gestiona el reabastecimiento lo antes posible.</p>\r\n    </div>\r\n</div>','fallido',1,'SMTP Error: Could not authenticate.','2026-04-29 02:53:04',NULL),(7,'admin@luxor.com','Actualización de Identidad - Orden #999','<div style=\"font-family: sans-serif; max-width: 600px; margin: auto; border: 1px solid #ddd; border-top: 4px solid #0056b3;\">\r\n    <div style=\"padding: 20px;\">\r\n        <h2 style=\"color: #1a1a1a;\">Estado de tu Verificación de Identidad (KYC)</h2>\r\n        <p>Hola <strong>Cliente</strong>,</p>\r\n        <p>El estado de tu verificación de identidad para la compra segura de la orden <strong>#999</strong> ha sido actualizado a:</p>\r\n        \r\n        <h3 style=\"color: #28a745;\">APROBADO</h3>\r\n        \r\n        <p>Tu documento es válido.</p>\r\n    </div>\r\n</div>','enviado',0,NULL,'2026-04-29 03:01:00','2026-04-29 03:01:02'),(8,'admin@luxor.com','Pago Confirmado - Orden #999','<div style=\"font-family: sans-serif; max-width: 600px; margin: auto; border: 1px solid #ddd; border-top: 4px solid #b8860b;\">\r\n    <div style=\"padding: 20px;\">\r\n        <h2 style=\"color: #1a1a1a;\">Actualización de Recaudo</h2>\r\n        <p>Hola <strong>Cliente</strong>,</p>\r\n        <p>Te informamos que el pago de tu orden <strong>#999</strong> ha sido confirmado por la transportadora Coordinadora.</p>\r\n        <p><strong>Monto Recaudado:</strong> $1,500,000.00</p>\r\n        <p>Gracias por confiar en LuxorCollection.</p>\r\n    </div>\r\n</div>','enviado',0,NULL,'2026-04-29 03:01:00','2026-04-29 03:01:05'),(9,'admin@luxor.com','ALERTA INVENTARIO: SKU-ORO-01','<div style=\"font-family: sans-serif; max-width: 600px; margin: auto; border: 1px solid #ddd; border-top: 4px solid #dc3545;\">\r\n    <div style=\"padding: 20px;\">\r\n        <h2 style=\"color: #dc3545;\">⚠️ Alerta de Inventario Crítico</h2>\r\n        <p>Atención Administrador,</p>\r\n        <p>El siguiente producto ha alcanzado su límite mínimo de inventario:</p>\r\n        <ul>\r\n            <li><strong>SKU:</strong> SKU-ORO-01</li>\r\n            <li><strong>Producto:</strong> Anillo Diamante</li>\r\n            <li><strong>Stock Actual:</strong> <span style=\"color: red; font-weight: bold;\">2</span> unidades</li>\r\n        </ul>\r\n        <p>Por favor, gestiona el reabastecimiento lo antes posible.</p>\r\n    </div>\r\n</div>','enviado',0,NULL,'2026-04-29 03:01:00','2026-04-29 03:01:07'),(10,'cliente1@luxor.com','Pago Confirmado - Orden #105','<div style=\"font-family: sans-serif; max-width: 600px; margin: auto; border: 1px solid #ddd; border-top: 4px solid #b8860b;\">\r\n    <div style=\"padding: 20px;\">\r\n        <h2 style=\"color: #1a1a1a;\">Actualización de Recaudo</h2>\r\n        <p>Hola <strong>Cliente Demo</strong>,</p>\r\n        <p>Te informamos que el pago de tu orden <strong>#105</strong> ha sido confirmado por la transportadora Coordinadora.</p>\r\n        <p><strong>Monto Recaudado:</strong> $1,250,000.00</p>\r\n        <p>Gracias por confiar en LuxorCollection.</p>\r\n    </div>\r\n</div>','enviado',0,NULL,'2026-04-29 03:15:06','2026-04-29 03:15:08'),(11,'admin@luxor.com','ALERTA INVENTARIO: JOY-ORO-001','<div style=\"font-family: sans-serif; max-width: 600px; margin: auto; border: 1px solid #ddd; border-top: 4px solid #dc3545;\">\r\n    <div style=\"padding: 20px;\">\r\n        <h2 style=\"color: #dc3545;\">⚠️ Alerta de Inventario Crítico</h2>\r\n        <p>Atención Administrador,</p>\r\n        <p>El siguiente producto ha alcanzado su límite mínimo de inventario:</p>\r\n        <ul>\r\n            <li><strong>SKU:</strong> JOY-ORO-001</li>\r\n            <li><strong>Producto:</strong> Cadena de Oro 18k</li>\r\n            <li><strong>Stock Actual:</strong> <span style=\"color: red; font-weight: bold;\">2</span> unidades</li>\r\n        </ul>\r\n        <p>Por favor, gestiona el reabastecimiento lo antes posible.</p>\r\n    </div>\r\n</div>','enviado',0,NULL,'2026-04-29 03:15:06','2026-04-29 03:15:10'),(12,'cliente1@luxor.com','Pago Confirmado - Orden #105','<div style=\"font-family: sans-serif; max-width: 600px; margin: auto; border: 1px solid #ddd; border-top: 4px solid #b8860b;\">\r\n    <div style=\"padding: 20px;\">\r\n        <h2 style=\"color: #1a1a1a;\">Actualización de Recaudo</h2>\r\n        <p>Hola <strong>Cliente Demo</strong>,</p>\r\n        <p>Te informamos que el pago de tu orden <strong>#105</strong> ha sido confirmado por la transportadora Coordinadora.</p>\r\n        <p><strong>Monto Recaudado:</strong> $1,250,000.00</p>\r\n        <p>Gracias por confiar en LuxorCollection.</p>\r\n    </div>\r\n</div>','enviado',0,NULL,'2026-04-29 03:20:04','2026-04-29 03:20:07'),(13,'cliente1@luxor.com','Actualización de Identidad - Orden #105','<div style=\"font-family: sans-serif; max-width: 600px; margin: auto; border: 1px solid #ddd; border-top: 4px solid #0056b3;\">\r\n    <div style=\"padding: 20px;\">\r\n        <h2 style=\"color: #1a1a1a;\">Estado de tu Verificación de Identidad (KYC)</h2>\r\n        <p>Hola <strong>Cliente Demo</strong>,</p>\r\n        <p>El estado de tu verificación de identidad para la compra segura de la orden <strong>#105</strong> ha sido actualizado a:</p>\r\n        \r\n        <h3 style=\"color: #28a745;\">APROBADO</h3>\r\n        \r\n        <p>Tu documento ha sido verificado correctamente para esta compra.</p>\r\n    </div>\r\n</div>','enviado',0,NULL,'2026-04-29 03:20:04','2026-04-29 03:20:09'),(14,'admin@luxor.com','ALERTA INVENTARIO: JOY-ORO-001','<div style=\"font-family: sans-serif; max-width: 600px; margin: auto; border: 1px solid #ddd; border-top: 4px solid #dc3545;\">\r\n    <div style=\"padding: 20px;\">\r\n        <h2 style=\"color: #dc3545;\">⚠️ Alerta de Inventario Crítico</h2>\r\n        <p>Atención Administrador,</p>\r\n        <p>El siguiente producto ha alcanzado su límite mínimo de inventario:</p>\r\n        <ul>\r\n            <li><strong>SKU:</strong> JOY-ORO-001</li>\r\n            <li><strong>Producto:</strong> Cadena de Oro 18k</li>\r\n            <li><strong>Stock Actual:</strong> <span style=\"color: red; font-weight: bold;\">2</span> unidades</li>\r\n        </ul>\r\n        <p>Por favor, gestiona el reabastecimiento lo antes posible.</p>\r\n    </div>\r\n</div>','enviado',0,NULL,'2026-04-29 03:20:04','2026-04-29 03:20:12'),(15,'admin@luxorcollection.com','Alerta Stock: estuche','<h2>⚠️ Alerta de Stock Crítico</h2>\r\n                    <p><strong>Material:</strong> estuche</p>\r\n                    <p><strong>Stock restante:</strong> 3 unidades</p>\r\n                    <p><strong>Alerta ID:</strong> 1</p>\r\n                    <hr>\r\n                    <p>Por favor revise el panel de administración para tomar acción.</p>','pendiente',0,NULL,'2026-05-05 06:02:58',NULL),(16,'admin@luxorcollection.com','Alerta Stock: estuche_premium','<h2>⚠️ Alerta de Stock Crítico</h2>\r\n                    <p><strong>Material:</strong> estuche_premium</p>\r\n                    <p><strong>Stock restante:</strong> 8 unidades</p>\r\n                    <p><strong>Alerta ID:</strong> 2</p>\r\n                    <hr>\r\n                    <p>Por favor revise el panel de administración para tomar acción.</p>','pendiente',0,NULL,'2026-05-05 06:02:58',NULL),(17,'admin@luxorcollection.com','Alerta Stock: manual','<h2>⚠️ Alerta de Stock Crítico</h2>\r\n                    <p><strong>Material:</strong> manual</p>\r\n                    <p><strong>Stock restante:</strong> 1 unidades</p>\r\n                    <p><strong>Alerta ID:</strong> 3</p>\r\n                    <hr>\r\n                    <p>Por favor revise el panel de administración para tomar acción.</p>','pendiente',0,NULL,'2026-05-05 06:02:58',NULL);
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `conciliaciones_diarias` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `fecha` date DEFAULT NULL,
  `total_registros` int(11) DEFAULT NULL,
  `total_correctos` int(11) DEFAULT NULL,
  `total_con_discrepancia` int(11) DEFAULT NULL,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
INSERT INTO `conciliaciones_diarias` VALUES (4,'2026-05-01',5,3,2,'2026-05-05 06:43:29');
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `configuracion` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `clave` varchar(50) DEFAULT NULL,
  `valor` varchar(100) DEFAULT NULL,
  `tipo` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
INSERT INTO `configuracion` VALUES (1,'trm_manual','4000',NULL),(2,'margen','1.2','float'),(3,'precio_oro_provider_primario','metals-api','string'),(4,'precio_oro_provider_secundario','kitco','string'),(5,'timeout_api','5','integer'),(6,'activo','1','boolean'),(7,'kyc_umbral','5000000','integer');
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `discrepancias_recaudo` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `orden_id` int(11) DEFAULT NULL,
  `monto_sistema` decimal(15,2) DEFAULT NULL,
  `monto_recaudado` decimal(15,2) DEFAULT NULL,
  `diferencia` decimal(15,2) DEFAULT NULL,
  `tipo` varchar(50) DEFAULT NULL,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
INSERT INTO `discrepancias_recaudo` VALUES (9,999,37275150.00,37275140.00,10.00,'faltante','2026-05-05 06:43:29'),(10,1004,0.00,200000.00,200000.00,'sobrante','2026-05-05 06:43:29');
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `historial_precios` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `producto_id` int(11) NOT NULL,
  `precio_anterior` decimal(10,2) DEFAULT NULL,
  `precio_nuevo` decimal(10,2) DEFAULT NULL,
  `trm_usada` decimal(10,2) DEFAULT NULL,
  `oro_usado` decimal(10,2) DEFAULT NULL,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
INSERT INTO `historial_precios` VALUES (1,11,2500.00,1155277.50,4100.00,55.25,'2026-04-08 23:34:56'),(2,12,1200.00,5028855.00,4100.00,55.25,'2026-04-08 23:34:56'),(3,13,12000.00,39415350.00,4100.00,55.25,'2026-04-08 23:34:56'),(4,14,8500.00,33978750.00,4100.00,55.25,'2026-04-08 23:34:56'),(5,15,500.00,33978750.00,4100.00,55.25,'2026-04-08 23:34:56'),(6,11,1155277.50,1155277.50,4100.00,55.25,'2026-04-08 23:45:18'),(7,12,5028855.00,5028855.00,4100.00,55.25,'2026-04-08 23:45:18'),(8,13,39415350.00,39415350.00,4100.00,55.25,'2026-04-08 23:45:18'),(9,14,33978750.00,33978750.00,4100.00,55.25,'2026-04-08 23:45:18'),(10,15,33978750.00,33978750.00,4100.00,55.25,'2026-04-08 23:45:18'),(11,11,1155277.50,1050727.50,4100.00,50.25,'2026-04-08 23:53:21'),(12,12,5028855.00,4573755.00,4100.00,50.25,'2026-04-08 23:53:21'),(13,13,39415350.00,35848350.00,4100.00,50.25,'2026-04-08 23:53:21'),(14,14,33978750.00,30903750.00,4100.00,50.25,'2026-04-08 23:53:21'),(15,15,33978750.00,30903750.00,4100.00,50.25,'2026-04-08 23:53:21'),(16,11,1050727.50,1092547.50,4100.00,52.25,'2026-04-09 04:15:55'),(17,12,4573755.00,4755795.00,4100.00,52.25,'2026-04-09 04:15:55'),(18,13,35848350.00,37275150.00,4100.00,52.25,'2026-04-09 04:15:55'),(19,14,30903750.00,32133750.00,4100.00,52.25,'2026-04-09 04:15:55'),(20,11,1092547.50,1092547.50,4100.00,52.25,'2026-04-18 01:03:43'),(21,12,4755795.00,4755795.00,4100.00,52.25,'2026-04-18 01:03:43'),(22,13,37275150.00,37275150.00,4100.00,52.25,'2026-04-18 01:03:43'),(23,14,32133750.00,32133750.00,4100.00,52.25,'2026-04-18 01:03:43');
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `inventario_packaging` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `insumo` varchar(50) DEFAULT NULL,
  `stock` int(11) DEFAULT NULL,
  `stock_minimo` int(11) DEFAULT 5,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
INSERT INTO `inventario_packaging` VALUES (1,'estuche',0,5),(2,'certificado',98,5),(3,'estuche_premium',50,5),(4,'manual',50,5);
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `kyc_documentos` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT 'ID unico del documento KYC',
  `usuario_id` int(11) DEFAULT NULL COMMENT 'FK a usuarios.id (para sprints futuros)',
  `tipo_documento` varchar(50) NOT NULL COMMENT 'Tipo: CC, CE, Pasaporte, Licencia, TI',
  `numero_documento` varchar(100) NOT NULL COMMENT 'Numero unico del documento',
  `documento_binario` longblob DEFAULT NULL COMMENT 'Archivo binario cifrado del documento',
  `nombre_archivo` varchar(255) DEFAULT NULL COMMENT 'Nombre original del archivo',
  `tamanio_bytes` int(11) DEFAULT NULL COMMENT 'Tamanio del archivo en bytes',
  `hash_documento` varchar(64) DEFAULT NULL COMMENT 'SHA256 del documento para validacion de integridad',
  `estado` enum('pendiente','aprobado','rechazado') DEFAULT 'pendiente' COMMENT 'Estado de validacion',
  `razon_rechazo` text DEFAULT NULL COMMENT 'Motivo del rechazo si aplica',
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Fecha de carga del documento',
  `validado_en` timestamp NULL DEFAULT NULL COMMENT 'Fecha de validacion',
  `admin_validador_id` int(11) DEFAULT NULL COMMENT 'ID del admin que valido el documento',
  PRIMARY KEY (`id`),
  UNIQUE KEY `numero_documento` (`numero_documento`),
  KEY `idx_usuario_id_kyc` (`usuario_id`),
  KEY `idx_numero_documento_kyc` (`numero_documento`),
  KEY `idx_estado_kyc` (`estado`),
  KEY `idx_creado_en_kyc` (`creado_en`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `kyc_solicitudes` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT 'ID ?nico de solicitud KYC',
  `usuario_id` int(11) NOT NULL COMMENT 'FK a usuarios.id',
  `orden_id` int(11) DEFAULT NULL COMMENT 'FK a ordenes.id (que dispar? el KYC)',
  `monto_declarado` decimal(15,2) NOT NULL COMMENT 'Monto de la orden que activ? KYC',
  `tipo_documento` varchar(50) NOT NULL COMMENT 'Tipo: CC, CE, Pasaporte, Licencia',
  `numero_documento` varchar(100) NOT NULL COMMENT 'N?mero ?nico del documento',
  `documento_ruta` varchar(255) DEFAULT NULL COMMENT 'Ruta del archivo cifrado en storage',
  `documento_hash` varchar(64) DEFAULT NULL COMMENT 'SHA256 del documento original',
  `estado` enum('pendiente_documento','documento_subido','en_revision','aprobado','rechazado') DEFAULT 'pendiente_documento' COMMENT 'Estado del flujo KYC',
  `razon_rechazo` text DEFAULT NULL COMMENT 'Motivo del rechazo si aplica',
  `validado_por_admin_id` int(11) DEFAULT NULL COMMENT 'ID del admin que valid?',
  `fecha_validacion` timestamp NULL DEFAULT NULL COMMENT 'Fecha de validaci?n',
  `intentos_upload` int(11) DEFAULT 0 COMMENT 'N?mero de intentos de upload',
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp(),
  `actualizado_en` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_usuario_id` (`usuario_id`),
  KEY `idx_estado` (`estado`),
  KEY `idx_numero_documento` (`numero_documento`),
  KEY `idx_estado_usuario` (`estado`,`usuario_id`),
  KEY `idx_creado_en` (`creado_en`),
  CONSTRAINT `fk_kyc_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=27 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Solicitudes KYC para compras > $5M (US-016)';
/*!40101 SET character_set_client = @saved_cs_client */;
INSERT INTO `kyc_solicitudes` VALUES (5,1,100,6000000.00,'pendiente','pendiente',NULL,NULL,'aprobado',NULL,2,'2026-04-22 02:32:19',0,'2026-04-22 02:32:19','2026-04-22 02:32:19'),(6,1,999,6000000.00,'pendiente','pendiente','storage/app/kyc/test.enc',NULL,'aprobado',NULL,1,'2026-04-22 02:55:14',0,'2026-04-22 02:46:49','2026-04-22 02:55:14'),(7,1,101,8000000.00,'pendiente','pendiente','storage/app/kyc/test.enc',NULL,'aprobado',NULL,1,'2026-04-22 04:08:18',0,'2026-04-22 04:08:18','2026-04-22 04:08:18'),(8,1,102,8000000.00,'pendiente','pendiente','storage/app/kyc/testa.enc',NULL,'aprobado',NULL,1,'2026-04-22 04:09:56',0,'2026-04-22 04:09:56','2026-04-22 04:09:56'),(9,1,3687,7000000.00,'pendiente','pendiente','storage/app/kyc/test_pendiente.enc',NULL,'aprobado',NULL,1,'2026-04-22 04:38:02',0,'2026-04-22 04:28:08','2026-04-22 04:38:02'),(10,1,103,7500000.00,'pendiente','pendiente','storage/app/kyc/test_pendiente.enc',NULL,'rechazado','No cumples con los requisitos para comprar un producto tan exclusivo',1,'2026-04-22 04:44:50',0,'2026-04-22 04:43:15','2026-04-22 04:44:50'),(11,1,104,5550000.00,'pendiente','pendiente','storage/app/kyc/test_pendiente.enc',NULL,'rechazado','no calificas',1,'2026-04-22 16:37:44',0,'2026-04-22 04:52:50','2026-04-22 16:37:44'),(12,1,105,6550000.00,'pendiente','pendiente','storage/app/kyc/test_pendiente.enc',NULL,'aprobado',NULL,1,'2026-04-22 04:56:09',0,'2026-04-22 04:54:57','2026-04-22 04:56:09'),(13,1,106,8000000.00,'pendiente','pendiente','storage/app/kyc/cedula.enc',NULL,'aprobado',NULL,1,'2026-04-22 16:17:01',0,'2026-04-22 16:17:01','2026-04-22 16:17:01'),(14,1,107,9500000.00,'pendiente','pendiente','storage/app/kyc/cedula.enc',NULL,'aprobado',NULL,1,'2026-04-22 16:25:15',0,'2026-04-22 16:25:14','2026-04-22 16:25:15'),(15,1,108,10000000.00,'pendiente','pendiente','storage/app/kyc/cedula.enc',NULL,'aprobado',NULL,1,'2026-04-22 16:35:21',0,'2026-04-22 16:35:21','2026-04-22 16:35:21'),(16,1,109,7550000.00,'pendiente','pendiente','storage/app/kyc/test_pendiente.enc',NULL,'rechazado','no cumples con los requisitos',1,'2026-04-22 16:40:51',0,'2026-04-22 16:39:30','2026-04-22 16:40:51'),(17,1,110,11000000.00,'pendiente','pendiente','storage/app/kyc/cedula.enc',NULL,'aprobado',NULL,1,'2026-04-22 16:41:17',0,'2026-04-22 16:41:17','2026-04-22 16:41:17'),(18,1,111,8550000.00,'pendiente','pendiente','storage/app/kyc/test_pendiente.enc',NULL,'aprobado',NULL,1,'2026-04-22 16:46:05',0,'2026-04-22 16:44:52','2026-04-22 16:46:05'),(19,1,112,5400000.00,'pendiente','pendiente','storage/app/kyc/cedula.enc',NULL,'aprobado',NULL,1,'2026-04-22 16:50:45',0,'2026-04-22 16:50:45','2026-04-22 16:50:45'),(20,1,113,5499000.00,'pendiente','pendiente','storage/app/kyc/cedula.enc',NULL,'aprobado',NULL,1,'2026-04-28 19:34:34',0,'2026-04-22 16:55:12','2026-04-28 19:34:34'),(21,1,114,8590000.00,'pendiente','pendiente','storage/app/kyc/test_pendiente.enc',NULL,'rechazado','No eres apto',1,'2026-04-22 16:56:46',0,'2026-04-22 16:56:09','2026-04-22 16:56:46'),(22,1,115,9590000.00,'pendiente','pendiente','storage/app/kyc/test_pendiente.enc',NULL,'documento_subido',NULL,NULL,NULL,0,'2026-04-22 16:57:14','2026-04-28 19:35:55'),(23,1,10842,6000000.00,'pendiente','pendiente','storage/app/kyc/cedula_test_1777410067.enc',NULL,'documento_subido',NULL,NULL,NULL,0,'2026-04-28 21:01:03','2026-04-28 21:01:07'),(24,1,10291,7000000.00,'pendiente','pendiente','storage/app/kyc/cedula_rechazo_1777410075.enc',NULL,'documento_subido',NULL,NULL,NULL,0,'2026-04-28 21:01:15','2026-04-28 21:01:15'),(25,1,5391,6000000.00,'pendiente','pendiente','storage/app/kyc/cedula_test_1777410181.enc',NULL,'aprobado',NULL,1,'2026-04-28 21:03:01',0,'2026-04-28 21:03:01','2026-04-28 21:03:01'),(26,1,7494,7000000.00,'pendiente','pendiente','storage/app/kyc/cedula_rechazo_1777410181.enc',NULL,'rechazado','Datos inconsistentes',1,'2026-04-28 21:03:01',0,'2026-04-28 21:03:01','2026-04-28 21:03:01');
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `orden_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `orden_id` int(11) NOT NULL,
  `producto_id` int(11) NOT NULL,
  `cantidad` int(11) NOT NULL DEFAULT 1,
  `precio_unitario` decimal(12,2) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `orden_id` (`orden_id`),
  KEY `producto_id` (`producto_id`),
  CONSTRAINT `orden_items_ibfk_1` FOREIGN KEY (`orden_id`) REFERENCES `ordenes` (`id`),
  CONSTRAINT `orden_items_ibfk_2` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ordenes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `usuario_id` int(11) DEFAULT NULL,
  `producto_id` int(11) NOT NULL,
  `cantidad` int(11) NOT NULL,
  `precio_unitario` decimal(10,2) DEFAULT NULL,
  `subtotal` decimal(10,2) DEFAULT NULL,
  `total` decimal(10,2) DEFAULT NULL COMMENT 'Total = subtotal + seguro + flete (HT-137)',
  `estado` varchar(50) NOT NULL DEFAULT 'pendiente',
  `guia_transporte` varchar(50) DEFAULT NULL,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp(),
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  `seguro_transporte` decimal(10,2) DEFAULT 0.00 COMMENT 'Seguro del 1% sobre valor (US-014)',
  `flete` decimal(10,2) DEFAULT 0.00 COMMENT 'Costo de env?o (3% o gratis)',
  `fecha_entrega_confirmada` datetime DEFAULT NULL,
  `fecha_garantia_vencimiento` datetime DEFAULT NULL,
  `numero_orden` varchar(50) DEFAULT NULL,
  `metodo_pago` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `numero_orden` (`numero_orden`),
  KEY `producto_id` (`producto_id`),
  KEY `idx_seguro_transporte` (`seguro_transporte`),
  KEY `idx_flete` (`flete`),
  KEY `idx_ordenes_usuario` (`usuario_id`),
  KEY `idx_ordenes_estado` (`estado`),
  KEY `idx_ordenes_fecha` (`fecha_creacion`),
  CONSTRAINT `ordenes_ibfk_1` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=1004 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
INSERT INTO `ordenes` VALUES (1,NULL,11,1,NULL,NULL,2500.00,'pagado',NULL,'2026-03-25 19:52:51','2026-12-29 22:57:46',0.00,0.00,NULL,NULL,NULL,NULL),(2,NULL,12,1,NULL,NULL,1200.00,'pagado',NULL,'2026-03-25 19:59:20','2026-12-29 22:57:46',0.00,0.00,NULL,NULL,NULL,NULL),(3,NULL,12,1,NULL,NULL,1200.00,'pagado',NULL,'2026-03-25 19:59:23','2026-12-29 22:57:46',0.00,0.00,NULL,NULL,NULL,NULL),(4,NULL,11,1,NULL,NULL,2500.00,'pagado',NULL,'2026-03-25 20:09:15','2026-12-29 22:57:46',0.00,0.00,NULL,NULL,NULL,NULL),(5,NULL,11,1,1000000.00,1000000.00,1010000.00,'pagado',NULL,'2026-04-18 03:04:00','2026-12-29 22:57:46',10000.00,0.00,NULL,NULL,NULL,NULL),(6,NULL,12,0,NULL,NULL,4755795.00,'pendiente',NULL,'2026-04-22 18:38:33','2026-12-29 22:57:46',0.00,0.00,'2026-04-22 18:38:33','2029-04-22 18:38:33',NULL,NULL),(7,NULL,12,1,NULL,NULL,4755795.00,'pagado',NULL,'2026-04-22 18:43:35','2026-12-29 22:57:46',0.00,0.00,'2026-04-22 18:43:35','2029-04-22 18:43:35',NULL,NULL),(8,NULL,13,1,NULL,NULL,37275150.00,'pagado',NULL,'2026-04-22 18:45:03','2026-12-29 22:57:46',0.00,0.00,'2026-04-22 18:45:03','2029-04-22 18:45:03',NULL,NULL),(9,NULL,14,1,NULL,NULL,32133750.00,'pagado','77700009','2026-04-28 19:59:23','2026-12-29 22:57:46',0.00,0.00,'2026-04-28 21:59:23','2029-04-28 21:59:23',NULL,NULL),(200,NULL,11,1,NULL,NULL,1092547.50,'pendiente',NULL,'2026-04-22 18:46:09','2026-12-29 22:57:46',0.00,0.00,'2026-04-22 18:46:09','2029-04-22 18:46:09',NULL,NULL),(995,NULL,12,1,4755795.00,4755795.00,4755795.00,'pagado',NULL,'2026-04-28 21:18:55','2026-12-29 22:57:46',0.00,0.00,NULL,NULL,NULL,NULL),(996,NULL,12,1,4755795.00,4755795.00,4755795.00,'pagado',NULL,'2026-04-28 21:18:55','2026-12-29 22:57:46',0.00,0.00,NULL,NULL,NULL,NULL),(997,NULL,11,1,1092547.50,1092547.50,1092547.50,'pagado',NULL,'2026-04-28 21:18:55','2026-12-29 22:57:46',0.00,0.00,NULL,NULL,NULL,NULL),(998,NULL,11,1,1092547.50,1092547.50,1092547.50,'pagado',NULL,'2026-04-28 21:18:55','2026-12-29 22:57:46',0.00,0.00,NULL,NULL,NULL,NULL),(999,NULL,13,1,37275150.00,37275150.00,37275150.00,'pagado',NULL,'2026-04-28 21:18:55','2026-12-29 22:57:46',0.00,0.00,NULL,NULL,NULL,NULL),(1001,NULL,11,1,1000000.00,1000000.00,1010000.00,'pagado',NULL,'2026-05-05 06:25:05','2026-12-29 22:57:46',0.00,0.00,NULL,NULL,NULL,NULL),(1003,NULL,11,1,1000000.00,1000000.00,1010000.00,'pagado',NULL,'2026-05-05 05:54:43','2026-12-29 22:57:46',10000.00,0.00,NULL,NULL,NULL,NULL);
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pagos_simulados` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `usuario_id` int(11) NOT NULL,
  `metodo` varchar(20) NOT NULL,
  `total` decimal(12,2) NOT NULL,
  `estado` varchar(20) NOT NULL,
  `detalle_json` text DEFAULT NULL,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `pagos_simulados_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `productos` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT 'ID ?nico del producto',
  `sku` varchar(100) NOT NULL COMMENT 'C?digo ?nico del cat?logo (Ej: ANILLO-ORO-001)',
  `nombre` varchar(255) NOT NULL COMMENT 'Nombre descriptivo del producto',
  `descripcion` text DEFAULT NULL COMMENT 'Descripci?n detallada',
  `material` varchar(100) NOT NULL COMMENT 'Material (Ej: Oro Blanco Ley.750, Plata Ley.925)',
  `peso_neto` decimal(8,2) NOT NULL COMMENT 'Peso neto en gramos (Validaci?n: > 0)',
  `pureza` varchar(50) NOT NULL COMMENT 'Pureza del material (Ej: 750, 925, 999)',
  `numero_serie` varchar(100) NOT NULL COMMENT 'N?mero ?nico de la pieza para autenticidad',
  `imagen_url` varchar(500) DEFAULT NULL,
  `precio` decimal(10,2) DEFAULT 0.00 COMMENT 'Precio base en COP (Validaci?n: >= 0)',
  `stock` int(11) DEFAULT 0 COMMENT 'Cantidad disponible en bodega (Validaci?n: >= 0)',
  `categoria` varchar(100) DEFAULT NULL COMMENT 'Categor?a del producto (Anillos, Cadenas, Relojes, Perfumes)',
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Fecha de creaci?n',
  `actualizado_en` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp() COMMENT '?ltima actualizaci?n',
  `es_grabado` tinyint(1) DEFAULT 0,
  `es_personalizado` tinyint(1) DEFAULT 0,
  `costo_produccion` decimal(12,2) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sku` (`sku`),
  KEY `idx_material` (`material`),
  KEY `idx_categoria` (`categoria`),
  KEY `idx_sku` (`sku`),
  KEY `idx_numero_serie` (`numero_serie`),
  KEY `idx_creado_en` (`creado_en`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
INSERT INTO `productos` VALUES (11,'ANILLO-ORO-001','Anillo Diamante Solitario','Anillo de compromiso con diamante de 1.5 quilates','Oro Blanco Ley.750',4.25,'750','ORO-BL-001-2026',NULL,1092547.50,1,'Anillos','2026-03-18 00:46:24','2026-05-05 05:03:49',1,0,437019.00),(12,'CADENA-ORO-001','Cadena Clasica Eslabon Cubano','Cadena de 45cm con eslabones cubanos entrelazados','Oro Amarillo Ley.750',18.50,'750','CADENA-AM-001-2026',NULL,4755795.00,3,'Cadenas','2026-03-18 00:46:24','2026-05-05 05:03:49',0,1,1902318.00),(13,'RELOJ-ROLEX-001','Rolex Datejust Automatico','Reloj suizo automatico con fecha y correa de oro','Acero Inoxidable con detalles en Oro',145.00,'Acero 316L','RX-DATEJUST-2026-001',NULL,37275150.00,1,'Relojes','2026-03-18 00:46:24','2026-05-05 05:03:49',0,0,14910060.00),(14,'RELOJ-OMEGA-001','Omega Seamaster Profesional','Reloj deportivo acuatico con resistencia 150m','Titanio con detalles en Oro',125.00,'Titanio Grado 5','OM-SEAMASTER-2026-001',NULL,32133750.00,2,'Relojes','2026-03-18 00:46:24','2026-05-05 05:03:49',0,0,12853500.00),(15,'PERFUME-CREED-001','Creed Aventus for Men','Perfume concentrado con notas de pina tropical y madera','Extracto de Perfume 100ml',125.00,'100% Natural','CREED-AVENTUS-2026-001',NULL,320000.00,5,'Perfumes','2026-03-18 00:46:24','2026-05-05 05:03:49',0,0,128000.00),(16,'PERFUME-CHANEL-001','Chanel Bleu de Chanel','Fragancia amaderada y aromatica con notas de pomelo y jengibre','Extracto de Perfume 100ml',110.00,'100% Natural','CHANEL-BLEU-2026-001',NULL,380000.00,8,'Perfumes','2026-03-18 00:46:24','2026-05-05 05:03:49',0,0,152000.00),(17,'PERFUME-DIOR-001','Dior Sauvage Eau de Parfum','Fragancia fresca y potente con notas de bergamota y pimienta','Extracto de Perfume 100ml',115.00,'100% Natural','DIOR-SAUVAGE-2026-001',NULL,410000.00,6,'Perfumes','2026-03-18 00:46:24','2026-05-05 05:03:49',0,0,164000.00),(18,'PERFUME-JPG-001','Jean Paul Gaultier Le Male','Fragancia clasica masculina con notas de menta y vainilla','Extracto de Perfume 75ml',95.00,'100% Natural','JPG-LEMALE-2026-001',NULL,290000.00,10,'Perfumes','2026-03-18 00:46:24','2026-05-05 05:03:49',0,0,116000.00),(19,'PERFUME-TOM-001','Tom Ford Private Blend Tobacco Vanille','Aroma intenso y sofisticado con notas de tabaco y vainilla','Extracto de Perfume 50ml',85.00,'100% Natural','TOM-FORD-TV-2026-001',NULL,520000.00,4,'Perfumes','2026-03-18 00:46:24','2026-05-05 05:03:49',0,0,208000.00);
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `rastreo_ordenes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `orden_id` int(11) NOT NULL,
  `estado` varchar(100) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `orden_id` (`orden_id`),
  KEY `fecha` (`fecha`),
  CONSTRAINT `rastreo_ordenes_ibfk_1` FOREIGN KEY (`orden_id`) REFERENCES `ordenes` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
INSERT INTO `rastreo_ordenes` VALUES (1,1,'confirmado','Tu pedido ha sido confirmado y esta siendo preparado.','2026-03-25 19:52:51'),(2,1,'en_preparacion','Tu pedido esta siendo preparado para envio.','2026-03-26 10:15:00'),(3,5,'confirmado','Tu pedido ha sido confirmado y esta siendo preparado.','2026-04-17 22:04:00'),(4,6,'pendiente_cod','Pedido registrado, pendiente de pago contraentrega.','2026-04-22 13:38:33'),(5,7,'confirmado','Tu pedido ha sido confirmado y esta siendo preparado.','2026-04-22 13:43:35'),(6,8,'confirmado','Tu pedido ha sido confirmado y esta siendo preparado.','2026-04-22 13:45:03'),(7,9,'confirmado','Tu pedido ha sido confirmado y esta siendo preparado.','2026-04-28 14:59:23'),(8,1001,'confirmado','Tu pedido ha sido confirmado y esta siendo preparado.','2026-05-05 01:25:05'),(9,1003,'confirmado','Tu pedido ha sido confirmado y esta siendo preparado.','2026-05-05 00:54:43');
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `rate_limiting` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT 'ID unico del registro de rate limiting',
  `email` varchar(255) NOT NULL COMMENT 'Email del usuario que intenta login',
  `ip_address` varchar(45) NOT NULL COMMENT 'Direccion IP desde donde se intenta el login',
  `intentos` int(11) DEFAULT 1 COMMENT 'Numero de intentos fallidos acumulados',
  `bloqueado_hasta` timestamp NULL DEFAULT NULL COMMENT 'Fecha y hora hasta cuando la cuenta esta bloqueada (30 minutos)',
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Fecha y hora del primer intento fallido',
  `actualizado_en` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp() COMMENT 'Ultima actualizacion del registro',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_email_ip` (`email`,`ip_address`),
  KEY `idx_bloqueado_hasta` (`bloqueado_hasta`),
  KEY `idx_creado_en` (`creado_en`),
  KEY `idx_intentos` (`intentos`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Rate limiting: Registra intentos fallidos de login';
/*!40101 SET character_set_client = @saved_cs_client */;
INSERT INTO `rate_limiting` VALUES (1,'cliente1@luxor.com','0.0.0.0',0,NULL,'2026-04-03 23:57:04','2026-04-08 18:07:23'),(2,'admin@luxor.com','0.0.0.0',5,'2026-04-04 07:27:06','2026-04-03 23:57:05','2026-04-03 23:57:06');
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `recaudos_coordinadora` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `numero_guia` varchar(50) DEFAULT NULL,
  `orden_id` int(11) DEFAULT NULL,
  `monto_recaudado` decimal(15,2) DEFAULT NULL,
  `fecha_recaudo` date DEFAULT NULL,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
INSERT INTO `recaudos_coordinadora` VALUES (16,'7771001',1001,1010000.00,'2026-05-01','2026-05-05 06:43:29'),(17,'7771002',995,4755795.00,'2026-05-01','2026-05-05 06:43:29'),(18,'7771003',997,1092547.50,'2026-05-01','2026-05-05 06:43:29'),(19,'7771004',999,37275140.00,'2026-05-01','2026-05-05 06:43:29'),(20,'7771005',1004,200000.00,'2026-05-01','2026-05-05 06:43:29');
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `solicitudes_devolucion` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `orden_id` int(11) NOT NULL,
  `motivo` text NOT NULL,
  `es_defecto` tinyint(1) DEFAULT 0,
  `estado` enum('pendiente','aprobado','rechazado') DEFAULT 'pendiente',
  `razon_rechazo` text DEFAULT NULL,
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
INSERT INTO `solicitudes_devolucion` VALUES (17,999,'Cambio de opinión, no me gustó',0,'pendiente',NULL,'2026-04-28 21:18:55'),(18,998,'No me gustó el diseño',0,'rechazado','Producto grabado o personalizado sin defecto de fábrica - No aplica devolución','2026-04-28 21:18:55'),(19,997,'El producto llegó rayado y con golpes',1,'pendiente',NULL,'2026-04-28 21:18:55'),(20,996,'Cambio de talla',0,'rechazado','Producto grabado o personalizado sin defecto de fábrica - No aplica devolución','2026-04-28 21:18:55'),(21,995,'El grabado está mal hecho, tiene errores',1,'pendiente',NULL,'2026-04-28 21:18:55');
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `solicitudes_garantia` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `orden_id` int(11) NOT NULL,
  `motivo` text DEFAULT NULL,
  `estado` enum('pendiente','aprobado','rechazado') DEFAULT 'pendiente',
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
INSERT INTO `solicitudes_garantia` VALUES (1,200,'Falla en el producto','pendiente','2026-04-22 18:13:58'),(2,200,'Falla en el producto','pendiente','2026-04-22 18:34:52'),(3,6,'Falla en el producto','pendiente','2026-04-22 18:38:33'),(4,7,'Falla en el producto - Test automático','pendiente','2026-04-22 18:43:35'),(5,8,'Falla en el producto - Test automático','pendiente','2026-04-22 18:45:03'),(6,200,'Falla en el producto - Test automático','pendiente','2026-04-22 18:46:09'),(7,9,'Falla en el producto - Test automático','pendiente','2026-04-28 19:59:23');
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT 'ID ?nico del usuario',
  `email` varchar(255) NOT NULL COMMENT 'Email ?nico del usuario',
  `nombre` varchar(255) NOT NULL COMMENT 'Nombre completo',
  `contrasena` varchar(255) NOT NULL COMMENT 'Password hasheado (bcrypt)',
  `password_hash` varchar(255) DEFAULT NULL COMMENT 'Password hasheado con bcrypt cost 12',
  `intentos_fallidos` int(11) DEFAULT 0 COMMENT 'Contador de intentos fallidos de login',
  `bloqueado_hasta` timestamp NULL DEFAULT NULL COMMENT 'Fecha/hora hasta cuando la cuenta esta bloqueada',
  `ultimo_login` timestamp NULL DEFAULT NULL COMMENT 'Fecha/hora del ultimo login exitoso',
  `ultimo_ip` varchar(45) DEFAULT NULL COMMENT 'IP del ultimo login',
  `rol` enum('cliente','admin') NOT NULL DEFAULT 'cliente',
  `activo` tinyint(1) DEFAULT 1 COMMENT 'Usuario activo o desactivado',
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Fecha de registro',
  `actualizado_en` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp() COMMENT '?ltima actualizaci?n',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_email_unico` (`email`),
  KEY `idx_bloqueado_hasta` (`bloqueado_hasta`),
  KEY `idx_rol` (`rol`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Usuarios del sistema (Sprint 3+)';
/*!40101 SET character_set_client = @saved_cs_client */;
INSERT INTO `usuarios` VALUES (1,'cliente1@luxor.com','Juan Cliente','','$2y$12$YJHMw2TWDrierrM3bHqDxusTnCtMpAKKG9/LglyTvjgEHrUnr00g.',0,NULL,'2026-04-08 18:07:23','0.0.0.0','cliente',1,'2026-04-03 23:57:04','2026-04-08 18:07:23'),(2,'admin@luxor.com','Admin Test','','$2y$12$SIYH6mh8Sxqw9VnfzCN2h.8nAJHdJNRqOF/jBYzo.Lb63RXGfA8Xe',0,NULL,NULL,NULL,'admin',1,'2026-04-03 23:57:05','2026-04-03 23:57:05');
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `variantes_productos` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT 'ID ?nico de la variante',
  `producto_id` int(11) NOT NULL COMMENT 'FK a productos.id',
  `tipo_variante` varchar(100) NOT NULL COMMENT 'Tipo de variante (diametro_mm, largo_cm, color, etc)',
  `valor_variante` varchar(100) NOT NULL COMMENT 'Valor espec?fico de la variante',
  `peso_adicional` decimal(8,2) DEFAULT 0.00 COMMENT 'Peso adicional por variante en gramos (Validaci?n: >= 0)',
  `precio_adicional` decimal(10,2) DEFAULT 0.00 COMMENT 'Precio adicional por variante en COP (Validaci?n: >= 0)',
  `creado_en` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Fecha de creaci?n',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_variante_unica` (`producto_id`,`tipo_variante`,`valor_variante`),
  KEY `idx_producto_id` (`producto_id`),
  KEY `idx_tipo_variante` (`tipo_variante`),
  CONSTRAINT `variantes_productos_ibfk_1` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

SET FOREIGN_KEY_CHECKS = 1;
