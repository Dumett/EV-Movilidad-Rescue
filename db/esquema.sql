-- ==========================================================================
-- BASE DE DATOS: EV-MOVILIDAD RESCUE (SQLite)
-- Archivo: db/esquema.sql
-- Descripción: Define la estructura relacional (tablas, llaves foráneas y
--              restricciones) y carga los datos iniciales (semilla) para el
--              catálogo de vehículos BYD y FAW Bestune, síntomas, guías de
--              autogestión, puntos de recarga y solicitudes en Cartagena.
-- ==========================================================================

-- Activa la validación estricta de llaves foráneas en SQLite
-- (por defecto SQLite no aplica las restricciones FOREIGN KEY hasta ejecutar esto)
PRAGMA foreign_keys = ON;

-- --------------------------------------------------------------------------
-- TABLA 1: vehiculos_modelos
-- Propósito: Almacena el catálogo de vehículos eléctricos soportados junto
--            con la ubicación física de componentes seguros de acceso básico.
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS vehiculos_modelos (
    id INTEGER PRIMARY KEY AUTOINCREMENT,   -- Identificador único autoincremental
    marca TEXT NOT NULL,                    -- Fabricante del vehículo (ej. BYD, FAW Bestune)
    modelo TEXT NOT NULL,                   -- Línea o referencia (ej. Seagull, Dolphin, NAT)
    anio_referencia TEXT,                   -- Rango de años compatibles (ej. 2024-2026)
    arquitectura TEXT,                      -- Plataforma eléctrica base (ej. e-Platform 3.0)
    ubicacion_bateria_12v TEXT,             -- Dónde encontrar la batería auxiliar de 12V
    ubicacion_guaya_carga TEXT              -- Dónde encontrar la guaya manual del puerto de carga
);

-- --------------------------------------------------------------------------
-- TABLA 2: sintomas_fallas
-- Propósito: Clasifica las fallas o testigos del tablero según el Semáforo
--            de Seguridad para definir si el conductor puede actuar o no.
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sintomas_fallas (
    id INTEGER PRIMARY KEY AUTOINCREMENT,   -- Identificador único del síntoma
    nombre TEXT NOT NULL,                   -- Título corto visible en el selector de la app
    codigo_referencia TEXT,                 -- Código interno técnico (ej. LOW-12V, HV-ISO)
    -- Restricción CHECK: solo permite los dos niveles oficiales del semáforo
    nivel_semaforo TEXT NOT NULL CHECK(nivel_semaforo IN ('VERDE_AUTOGESTION', 'ROJO_ALTO_VOLTAJE')),
    descripcion_corta TEXT NOT NULL,        -- Resumen del problema detectado
    advertencia_seguridad TEXT NOT NULL     -- Aviso crítico de prevención antes de actuar
);

-- --------------------------------------------------------------------------
-- TABLA 3: guias_paso_a_paso
-- Propósito: Guarda las instrucciones ordenadas de autogestión segura.
--            Aplica únicamente para síntomas de Nivel Verde.
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS guias_paso_a_paso (
    id INTEGER PRIMARY KEY AUTOINCREMENT,   -- Identificador único del paso
    sintoma_id INTEGER NOT NULL,            -- Relación con la tabla sintomas_fallas
    orden_paso INTEGER NOT NULL,            -- Número secuencial del paso (1, 2, 3...)
    titulo_paso TEXT NOT NULL,              -- Encabezado breve de la acción
    instruccion TEXT NOT NULL,              -- Explicación detallada y segura para el conductor
    -- Llave foránea: si se elimina un síntoma, se borran automáticamente sus pasos (ON DELETE CASCADE)
    FOREIGN KEY (sintoma_id) REFERENCES sintomas_fallas(id) ON DELETE CASCADE
);

-- --------------------------------------------------------------------------
-- TABLA 4: puntos_recarga
-- Propósito: Registra las estaciones de carga en Cartagena de Indias para
--            mostrarlas en el mapa interactivo (Leaflet.js) y en la lista.
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS puntos_recarga (
    id INTEGER PRIMARY KEY AUTOINCREMENT,   -- Identificador único de la estación
    nombre TEXT NOT NULL,                   -- Nombre comercial o referencia del punto
    direccion TEXT NOT NULL,                -- Dirección física en la ciudad
    tipo_conector TEXT NOT NULL,            -- Estándar de enchufe (Tipo 2, CCS2, GB/T)
    potencia_kw TEXT,                       -- Capacidad de carga (ej. 22 kW, 50 kW)
    latitud REAL NOT NULL,                  -- Coordenada geográfica de latitud para el mapa
    longitud REAL NOT NULL,                 -- Coordenada geográfica de longitud para el mapa
    estado TEXT DEFAULT 'DISPONIBLE'        -- Disponibilidad inicial por defecto
);

-- --------------------------------------------------------------------------
-- TABLA 5: solicitudes_asistencia
-- Propósito: Almacena los tickets de auxilio vial enviados desde la app
--            (Nivel Rojo o casos no resueltos) para gestionarlos en el panel técnico.
-- --------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS solicitudes_asistencia (
    id INTEGER PRIMARY KEY AUTOINCREMENT,   -- Número de ticket único de atención
    modelo_id INTEGER,                      -- ID del vehículo seleccionado (opcional / permite NULL)
    sintoma_id INTEGER,                     -- ID del síntoma reportado (opcional / permite NULL)
    nombre_conductor TEXT NOT NULL,         -- Nombre completo de quien pide auxilio
    telefono TEXT NOT NULL,                 -- Teléfono o WhatsApp de contacto
    latitud REAL,                           -- Coordenada GPS latitud capturada en el celular
    longitud REAL,                          -- Coordenada GPS longitud capturada en el celular
    notas TEXT,                             -- Observaciones adicionales escritas por el conductor
    -- Estado del flujo de atención; inicia siempre en 'PENDIENTE'
    estado TEXT DEFAULT 'PENDIENTE' CHECK(estado IN ('PENDIENTE', 'EN_CAMINO', 'RESUELTO')),
    -- Fecha y hora automática del servidor al crear la solicitud
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    -- Llaves foráneas hacia los catálogos de modelos y síntomas
    FOREIGN KEY (modelo_id) REFERENCES vehiculos_modelos(id),
    FOREIGN KEY (sintoma_id) REFERENCES sintomas_fallas(id)
);
-- 6. Usuarios y control de roles (Conductor y Técnico)
CREATE TABLE IF NOT EXISTS usuarios (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nombre TEXT NOT NULL,
    correo TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    rol TEXT NOT NULL DEFAULT 'usuario' CHECK(rol IN ('usuario', 'tecnico')),
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- ==========================================================================
-- DATOS INICIALES (SEMILLA / SEED DATA)
-- Propósito: Poblar las tablas con información base lista para operar y probar.
-- ==========================================================================

-- 1. Modelos eléctricos soportados: BYD y FAW Bestune
INSERT INTO vehiculos_modelos (marca, modelo, anio_referencia, arquitectura, ubicacion_bateria_12v, ubicacion_guaya_carga) VALUES
('BYD', 'Seagull', '2024-2026', 'e-Platform 3.0', 'Bajo el capó, costado izquierdo del motor', 'Bajo el capó, costado derecho junto al puerto'),
('BYD', 'Dolphin', '2023-2026', 'e-Platform 3.0', 'Bajo el capó, lado del conductor', 'Interior del capó, detrás del guardabarros delantero derecho'),
('BYD', 'Yuan Up', '2024-2026', 'e-Platform 3.0', 'Bajo el capó, compartimento lateral izquierdo', 'Costado derecho del compartimento delantero'),
('BYD', 'Song Plus EV', '2023-2026', 'e-Platform 3.0', 'Bajo el capó, detrás de la cubierta lateral', 'Panel lateral interior del baúl (lado del puerto)'),
('FAW Bestune', 'NAT', '2023-2026', 'Eléctrica Urbana', 'Bajo el capó delantero, soporte izquierdo', 'Compartimento lateral derecho del frontal'),
('FAW Bestune', 'Xiaoma', '2024-2026', 'Micro-EV Urbana', 'Bajo el capó delantero', 'Acceso interno junto al faro delantero derecho');

-- 2. Catálogo de síntomas (5 de Nivel Verde y 3 de Nivel Rojo)
INSERT INTO sintomas_fallas (nombre, codigo_referencia, nivel_semaforo, descripcion_corta, advertencia_seguridad) VALUES
-- Casos de autogestión segura (Baja tensión / Nivel Verde)
('No enciende / Pantalla apagada (Batería 12V)', 'LOW-12V', 'VERDE_AUTOGESTION', 'El vehículo no responde a la llave inteligente ni activa modo READY.', 'No desconecte ni toque cables de color naranja. Solo manipule bornes de 12V.'),
('Pistola de carga bloqueada en el puerto', 'CHG-LOCK', 'VERDE_AUTOGESTION', 'El cable del cargador no se libera tras finalizar la carga.', 'Asegúrese de que la estación de carga haya detenido el suministro antes de tirar de la guaya.'),
('Pantalla congelada o sin respuesta', 'INF-RST', 'VERDE_AUTOGESTION', 'El sistema multimedia no reacciona o se queda en negro.', 'Realice el reinicio únicamente con el vehículo en posición P (Parking) y detenido.'),
('Llave inteligente sin batería', 'KEY-BAT', 'VERDE_AUTOGESTION', 'El auto no detecta la llave al presionar el botón de encendido.', 'Procedimiento seguro de respaldo autorizado por el fabricante.'),
('Pinchazo leve de neumático', 'TIRE-01', 'VERDE_AUTOGESTION', 'Pérdida de presión en una llanta en vía.', 'Estacione en un lugar seguro, encienda luces estacionarias y ponga el triángulo reflectivo.'),
-- Casos críticos que bloquean la autogestión (Alto voltaje / Nivel Rojo)
('Alerta de falla de aislamiento / Alto Voltaje', 'HV-ISO', 'ROJO_ALTO_VOLTAJE', 'Testigo rojo de batería o sistema eléctrico en el tablero.', 'PELIGRO: Sistema de 400V-800V. No toque cables naranjas ni abra tapas selladas.'),
('Sobrecalentamiento de batería de tracción', 'HV-TEMP', 'ROJO_ALTO_VOLTAJE', 'Olor inusual, humo o alerta crítica de temperatura de batería.', 'Aléjese del vehículo al menos 15 metros y solicite asistencia técnica inmediata.'),
('Freno electrónico trabado o fallo en motor', 'DRV-LOCK', 'ROJO_ALTO_VOLTAJE', 'El vehículo no avanza, no libera P o requiere remolque.', 'Prohibido remolcar arrastrando llantas. Exija grúa de plataforma plana.');

-- 3. Guías paso a paso vinculadas a los síntomas de Nivel Verde
INSERT INTO guias_paso_a_paso (sintoma_id, orden_paso, titulo_paso, instruccion) VALUES
-- Pasos para Batería 12V (sintoma_id = 1)
(1, 1, 'Verifique posición P', 'Asegúrese de que el freno de estacionamiento esté puesto y abra el capó delantero.'),
(1, 2, 'Ubique la batería auxiliar de 12V', 'Identifique los bornes positivo (+) rojo y negativo (-) negro de la batería pequeña de 12V.'),
(1, 3, 'Conecte arrancador portátil de 12V', 'Coloque la pinza roja en el borne (+) y la pinza negra en una masa metálica o borne (-). No invierta la polaridad.'),
(1, 4, 'Encienda el vehículo', 'Espere 30 segundos, pise el freno y presione Start hasta que aparezca READY en el tablero.'),

-- Pasos para Pistola de carga bloqueada (sintoma_id = 2)
(2, 1, 'Detenga la carga', 'Finalice la sesión desde la app del cargador o presione el botón de desbloqueo de la llave.'),
(2, 2, 'Ubique la guaya de liberación manual', 'Abra el capó o el panel lateral del baúl según su modelo y localice la argolla o guaya de emergencia.'),
(2, 3, 'Tire suavemente', 'Jale la guaya con firmeza pero sin brusquedad mientras otra persona retira la pistola del puerto.'),

-- Pasos para Pantalla congelada (sintoma_id = 3)
(3, 1, 'Ponga el vehículo en P', 'Detenga el auto por completo y asegúrese de estar en Parking.'),
(3, 2, 'Reinicio suave', 'Mantenga presionado el botón de volumen / encendido del radio o pantalla durante 10 a 15 segundos.'),
(3, 3, 'Espere el reinicio', 'Suelte el botón cuando la pantalla se apague; volverá a encender en menos de un minuto.'),

-- Pasos para Llave inteligente sin batería (sintoma_id = 4)
(4, 1, 'Use la llave mecánica', 'Extraiga el espadín metálico oculto en la llave inteligente para abrir la puerta del conductor.'),
(4, 2, 'Acerque la llave al lector', 'Coloque la llave pegada al ícono de llave/antena (en la consola central o portavasos según modelo).'),
(4, 3, 'Encienda el vehículo', 'Pise el freno y presione el botón Start; el sistema detectará el chip de respaldo sin necesitar pila.'),

-- Pasos para Pinchazo leve de neumático (sintoma_id = 5)
(5, 1, 'Asegure la zona', 'Encienda las estacionarias, póngase el chaleco y ubique el triángulo de seguridad.'),
(5, 2, 'Aplique sellador/compresor', 'Conecte la manguera del kit de reparación del baúl a la válvula del neumático y al conector de 12V.'),
(5, 3, 'Infle a presión recomendada', 'Encienda el compresor hasta alcanzar la presión indicada en la etiqueta de la puerta del conductor.');

-- 4. Puntos de recarga en Cartagena de Indias (coordenadas referenciales para el mapa)
INSERT INTO puntos_recarga (nombre, direccion, tipo_conector, potencia_kw, latitud, longitud, estado) VALUES
('Estación Centro Histórico - La Matuna', 'Av. Venezuela, Centro, Cartagena', 'Tipo 2 / GB/T', '22 kW', 10.4225, -75.5468, 'DISPONIBLE'),
('Punto de Carga Bocagrande', 'Cra. 1 con Calle 8, Bocagrande, Cartagena', 'Tipo 2 / CCS2', '50 kW', 10.4021, -75.5542, 'DISPONIBLE'),
('Estación Mallplaza El Castillo', 'Av. Pedro de Heredia #13-189, Cartagena', 'Tipo 2', '7.4 kW', 10.4212, -75.5359, 'DISPONIBLE'),
('Punto de Carga Zona Norte', 'Vía al Mar Km 12, Serena del Mar, Cartagena', 'CCS2 / GB/T', '60 kW', 10.5114, -75.4956, 'DISPONIBLE'),
('Estación Castellana', 'Av. Pedro de Heredia, CC La Castellana, Cartagena', 'Tipo 2', '11 kW', 10.4018, -75.4910, 'DISPONIBLE');
