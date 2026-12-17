-- ==========================================================
-- BASE DE DATOS: EV-MOVILIDAD RESCUE (SQLite)
-- Modelos: BYD y FAW Bestune | Ubicación: Cartagena de Indias
-- ==========================================================

PRAGMA foreign_keys = ON;

-- 1. Catálogo de modelos eléctricos soportados
CREATE TABLE IF NOT EXISTS vehiculos_modelos (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    marca TEXT NOT NULL,
    modelo TEXT NOT NULL,
    anio_referencia TEXT,
    arquitectura TEXT,
    ubicacion_bateria_12v TEXT,
    ubicacion_guaya_carga TEXT
);

-- 2. Síntomas y fallas clasificadas por Semáforo de Seguridad
CREATE TABLE IF NOT EXISTS sintomas_fallas (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nombre TEXT NOT NULL,
    codigo_referencia TEXT,
    nivel_semaforo TEXT NOT NULL CHECK(nivel_semaforo IN ('VERDE_AUTOGESTION', 'ROJO_ALTO_VOLTAJE')),
    descripcion_corta TEXT NOT NULL,
    advertencia_seguridad TEXT NOT NULL
);

-- 3. Guías paso a paso (Solo para NIVEL VERDE - permitidas por fabricante)
CREATE TABLE IF NOT EXISTS guias_paso_a_paso (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    sintoma_id INTEGER NOT NULL,
    orden_paso INTEGER NOT NULL,
    titulo_paso TEXT NOT NULL,
    instruccion TEXT NOT NULL,
    FOREIGN KEY (sintoma_id) REFERENCES sintomas_fallas(id) ON DELETE CASCADE
);

-- 4. Puntos de recarga en Cartagena
CREATE TABLE IF NOT EXISTS puntos_recarga (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nombre TEXT NOT NULL,
    direccion TEXT NOT NULL,
    tipo_conector TEXT NOT NULL,
    potencia_kw TEXT,
    latitud REAL NOT NULL,
    longitud REAL NOT NULL,
    estado TEXT DEFAULT 'DISPONIBLE'
);

-- 5. Solicitudes de asistencia técnica (Nivel Rojo o sin resolver)
CREATE TABLE IF NOT EXISTS solicitudes_asistencia (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    modelo_id INTEGER,
    sintoma_id INTEGER,
    nombre_conductor TEXT NOT NULL,
    telefono TEXT NOT NULL,
    latitud REAL,
    longitud REAL,
    notas TEXT,
    estado TEXT DEFAULT 'PENDIENTE' CHECK(estado IN ('PENDIENTE', 'EN_CAMINO', 'RESUELTO')),
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (modelo_id) REFERENCES vehiculos_modelos(id),
    FOREIGN KEY (sintoma_id) REFERENCES sintomas_fallas(id)
);

-- ==========================================================
-- DATOS INICIALES (SEMILLA)
-- ==========================================================

-- Modelos BYD y FAW Bestune
INSERT INTO vehiculos_modelos (marca, modelo, anio_referencia, arquitectura, ubicacion_bateria_12v, ubicacion_guaya_carga) VALUES
('BYD', 'Seagull', '2024-2026', 'e-Platform 3.0', 'Bajo el capó, costado izquierdo del motor', 'Bajo el capó, costado derecho junto al puerto'),
('BYD', 'Dolphin', '2023-2026', 'e-Platform 3.0', 'Bajo el capó, lado del conductor', 'Interior del capó, detrás del guardabarros delantero derecho'),
('BYD', 'Yuan Up', '2024-2026', 'e-Platform 3.0', 'Bajo el capó, compartimento lateral izquierdo', 'Costado derecho del compartimento delantero'),
('BYD', 'Song Plus EV', '2023-2026', 'e-Platform 3.0', 'Bajo el capó, detrás de la cubierta lateral', 'Panel lateral interior del baúl (lado del puerto)'),
('FAW Bestune', 'NAT', '2023-2026', 'Eléctrica Urbana', 'Bajo el capó delantero, soporte izquierdo', 'Compartimento lateral derecho del frontal'),
('FAW Bestune', 'Xiaoma', '2024-2026', 'Micro-EV Urbana', 'Bajo el capó delantero', 'Acceso interno junto al faro delantero derecho');

-- Síntomas (Nivel Verde y Nivel Rojo)
INSERT INTO sintomas_fallas (nombre, codigo_referencia, nivel_semaforo, descripcion_corta, advertencia_seguridad) VALUES
('No enciende / Pantalla apagada (Batería 12V)', 'LOW-12V', 'VERDE_AUTOGESTION', 'El vehículo no responde a la llave inteligente ni activa modo READY.', 'No desconecte ni toque cables de color naranja. Solo manipule bornes de 12V.'),
('Pistola de carga bloqueada en el puerto', 'CHG-LOCK', 'VERDE_AUTOGESTION', 'El cable del cargador no se libera tras finalizar la carga.', 'Asegúrese de que la estación de carga haya detenido el suministro antes de tirar de la guaya.'),
('Pantalla congelada o sin respuesta', 'INF-RST', 'VERDE_AUTOGESTION', 'El sistema multimedia no reacciona o se queda en negro.', 'Realice el reinicio únicamente con el vehículo en posición P (Parking) y detenido.'),
('Llave inteligente sin batería', 'KEY-BAT', 'VERDE_AUTOGESTION', 'El auto no detecta la llave al presionar el botón de encendido.', 'Procedimiento seguro de respaldo autorizado por el fabricante.'),
('Pinchazo leve de neumático', 'TIRE-01', 'VERDE_AUTOGESTION', 'Pérdida de presión en una llanta en vía.', 'Estacione en un lugar seguro, encienda luces estacionarias y ponga el triángulo reflectivo.'),
('Alerta de falla de aislamiento / Alto Voltaje', 'HV-ISO', 'ROJO_ALTO_VOLTAJE', 'Testigo rojo de batería o sistema eléctrico en el tablero.', 'PELIGRO: Sistema de 400V-800V. No toque cables naranjas ni abra tapas selladas.'),
('Sobrecalentamiento de batería de tracción', 'HV-TEMP', 'ROJO_ALTO_VOLTAJE', 'Olor inusual, humo o alerta crítica de temperatura de batería.', 'Aléjese del vehículo al menos 15 metros y solicite asistencia técnica inmediata.'),
('Freno electrónico trabado o fallo en motor', 'DRV-LOCK', 'ROJO_ALTO_VOLTAJE', 'El vehículo no avanza, no libera P o requiere remolque.', 'Prohibido remolcar arrastrando llantas. Exija grúa de plataforma plana.');

-- Guías paso a paso para Nivel Verde
INSERT INTO guias_paso_a_paso (sintoma_id, orden_paso, titulo_paso, instruccion) VALUES
-- Batería 12V (id 1)
(1, 1, 'Verifique posición P', 'Asegúrese de que el freno de estacionamiento esté puesto y abra el capó delantero.'),
(1, 2, 'Ubique la batería auxiliar de 12V', 'Identifique los bornes positivo (+) rojo y negativo (-) negro de la batería pequeña de 12V.'),
(1, 3, 'Conecte arrancador portátil de 12V', 'Coloque la pinza roja en el borne (+) y la pinza negra en una masa metálica o borne (-). No invierta la polaridad.'),
(1, 4, 'Encienda el vehículo', 'Espere 30 segundos, pise el freno y presione Start hasta que aparezca READY en el tablero.'),

-- Pistola bloqueada (id 2)
(2, 1, 'Detenga la carga', 'Finalice la sesión desde la app del cargador o presione el botón de desbloqueo de la llave.'),
(2, 2, 'Ubique la guaya de liberación manual', 'Abra el capó o el panel lateral del baúl según su modelo y localice la argolla o guaya de emergencia.'),
(2, 3, 'Tire suavemente', 'Jale la guaya con firmeza pero sin brusquedad mientras otra persona retira la pistola del puerto.'),

-- Pantalla congelada (id 3)
(3, 1, 'Ponga el vehículo en P', 'Detenga el auto por completo y asegúrese de estar en Parking.'),
(3, 2, 'Reinicio suave', 'Mantenga presionado el botón de volumen / encendido del radio o pantalla durante 10 a 15 segundos.'),
(3, 3, 'Espere el reinicio', 'Suelte el botón cuando la pantalla se apague; volverá a encender en menos de un minuto.'),

-- Llave sin batería (id 4)
(4, 1, 'Use la llave mecánica', 'Extraiga el espadín metálico oculto en la llave inteligente para abrir la puerta del conductor.'),
(4, 2, 'Acerque la llave al lector', 'Coloque la llave pegada al ícono de llave/antena (en la consola central o portavasos según modelo).'),
(4, 3, 'Encienda el vehículo', 'Pise el freno y presione el botón Start; el sistema detectará el chip de respaldo sin necesitar pila.'),

-- Pinchazo (id 5)
(5, 1, 'Asegure la zona', 'Encienda las estacionarias, póngase el chaleco y ubique el triángulo de seguridad.'),
(5, 2, 'Aplique sellador/compresor', 'Conecte la manguera del kit de reparación del baúl a la válvula del neumático y al conector de 12V.'),
(5, 3, 'Infle a presión recomendada', 'Encienda el compresor hasta alcanzar la presión indicada en la etiqueta de la puerta del conductor.');

-- Puntos de recarga en Cartagena (Referenciales para mapa)
INSERT INTO puntos_recarga (nombre, direccion, tipo_conector, potencia_kw, latitud, longitud, estado) VALUES
('Estación Centro Histórico - La Matuna', 'Av. Venezuela, Centro, Cartagena', 'Tipo 2 / GB/T', '22 kW', 10.4225, -75.5468, 'DISPONIBLE'),
('Punto de Carga Bocagrande', 'Cra. 1 con Calle 8, Bocagrande, Cartagena', 'Tipo 2 / CCS2', '50 kW', 10.4021, -75.5542, 'DISPONIBLE'),
('Estación Mallplaza El Castillo', 'Av. Pedro de Heredia #13-189, Cartagena', 'Tipo 2', '7.4 kW', 10.4212, -75.5359, 'DISPONIBLE'),
('Punto de Carga Zona Norte', 'Vía al Mar Km 12, Serena del Mar, Cartagena', 'CCS2 / GB/T', '60 kW', 10.5114, -75.4956, 'DISPONIBLE'),
('Estación Castellana', 'Av. Pedro de Heredia, CC La Castellana, Cartagena', 'Tipo 2', '11 kW', 10.4018, -75.4910, 'DISPONIBLE');