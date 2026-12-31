<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Equipment;
use App\Models\EquipmentKit;
use App\Models\Incident;
use App\Models\IncidentLog;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\MovimientoRefaccion;
use App\Models\Refaccion;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with roles, categories, equipment, loans, and technical tickets.
     */
    public function run(): void
    {
        $password = Hash::make('password123');

        // 1. Usuarios con todos los cargos requeridos por el sistema
        $admin = User::firstOrCreate(
            ['email' => 'admin@universidad.edu.mx'],
            [
                'name' => 'Dr. Carlos Mendoza Silva',
                'password' => $password,
                'role' => User::ROLE_ADMIN,
                'user_type' => User::TYPE_ADMINISTRATIVO,
                'institutional_id' => 'EMP-00101',
                'career_or_department' => 'Dirección de Tecnologías de Información',
                'phone' => '555-101-0001',
                'status' => 'activo',
            ]
        );

        $supervisor = User::firstOrCreate(
            ['email' => 'supervisor@universidad.edu.mx'],
            [
                'name' => 'Mtra. Laura Patricia Gómez',
                'password' => $password,
                'role' => User::ROLE_SUPERVISOR,
                'user_type' => User::TYPE_ADMINISTRATIVO,
                'institutional_id' => 'EMP-00102',
                'career_or_department' => 'Supervisión Académica y Auditoría',
                'phone' => '555-101-0002',
                'status' => 'activo',
            ]
        );

        $encargadoActivos = User::firstOrCreate(
            ['email' => 'activos@universidad.edu.mx'],
            [
                'name' => 'Ing. Fernando Castillo Ruiz',
                'password' => $password,
                'role' => User::ROLE_ENCARGADO_ACTIVOS,
                'user_type' => User::TYPE_ADMINISTRATIVO,
                'institutional_id' => 'EMP-00103',
                'career_or_department' => 'Control Patrimonial y Almacén',
                'phone' => '555-101-0003',
                'status' => 'activo',
            ]
        );

        $encargadoPrestamos = User::firstOrCreate(
            ['email' => 'prestamos@universidad.edu.mx'],
            [
                'name' => 'Lic. Mariana Soto Vega',
                'password' => $password,
                'role' => User::ROLE_ENCARGADO_PRESTAMOS,
                'user_type' => User::TYPE_ADMINISTRATIVO,
                'institutional_id' => 'EMP-00104',
                'career_or_department' => 'Módulo Central de Préstamo de Equipos',
                'phone' => '555-101-0004',
                'status' => 'activo',
            ]
        );

        $tecnico = User::firstOrCreate(
            ['email' => 'tecnico@universidad.edu.mx'],
            [
                'name' => 'Téc. Roberto Valenzuela Gil',
                'password' => $password,
                'role' => User::ROLE_TECNICO,
                'user_type' => User::TYPE_ADMINISTRATIVO,
                'institutional_id' => 'EMP-00105',
                'career_or_department' => 'Departamento de Soporte Técnico y Mantenimiento',
                'phone' => '555-101-0005',
                'status' => 'activo',
            ]
        );

        // Docente universitario (Rol: usuario)
        $docente = User::firstOrCreate(
            ['email' => 'docente@universidad.edu.mx'],
            [
                'name' => 'Prof. Alejandro Morales Domínguez',
                'password' => $password,
                'role' => User::ROLE_USUARIO,
                'user_type' => User::TYPE_DOCENTE,
                'institutional_id' => 'DOC-84210',
                'career_or_department' => 'Facultad de Ingeniería y Ciencias',
                'phone' => '555-202-0010',
                'status' => 'activo',
            ]
        );

        // Alumno universitario (Rol: usuario)
        $alumno = User::firstOrCreate(
            ['email' => 'alumno@universidad.edu.mx'],
            [
                'name' => 'Sofía Ramírez Hernández',
                'password' => $password,
                'role' => User::ROLE_USUARIO,
                'user_type' => User::TYPE_ALUMNO,
                'institutional_id' => 'ALU-20240189',
                'career_or_department' => 'Ingeniería en Software',
                'phone' => '555-303-0020',
                'status' => 'activo',
            ]
        );

        // 2. Categorías de equipos institucionales con nombres comprensibles y sin tecnicismos
        $catLaptops = Category::firstOrCreate(
            ['code' => 'LAP'],
            [
                'name' => 'Laptops y Computadoras',
                'description' => 'Equipos portátiles para trabajo, clases y presentaciones.',
                'is_active' => true,
            ]
        );

        $catProyectores = Category::firstOrCreate(
            ['code' => 'PROY'],
            [
                'name' => 'Proyectores y Pantallas',
                'description' => 'Equipos para proyectar video y presentaciones en salas y aulas.',
                'is_active' => true,
            ]
        );

        $catAudio = Category::firstOrCreate(
            ['code' => 'AUD'],
            [
                'name' => 'Bocinas y Micrófonos',
                'description' => 'Equipo de audio, micrófonos y sonido para eventos y conferencias.',
                'is_active' => true,
            ]
        );

        $catRedes = Category::firstOrCreate(
            ['code' => 'RED'],
            [
                'name' => 'Redes e Internet',
                'description' => 'Routers, switches y cables para conexión de red.',
                'is_active' => true,
            ]
        );

        $catPerifericos = Category::firstOrCreate(
            ['code' => 'PER'],
            [
                'name' => 'Accesorios y Cables',
                'description' => 'Teclados, mouse, adaptadores HDMI, cables y extensiones.',
                'is_active' => true,
            ]
        );

        // 3. Equipos físicos con imágenes y nombres lógicos
        $lap1 = Equipment::firstOrCreate(
            ['inventory_code' => 'ACT-LAP-001'],
            [
                'category_id' => $catLaptops->id,
                'serial_number' => 'DELL-LAT-87421',
                'name' => 'Dell Latitude 5420 i7 16GB',
                'brand' => 'Dell',
                'model' => 'Latitude 5420',
                'specifications' => 'Intel Core i7 11va Gen, 16GB RAM, SSD 512GB NVMe, Pantalla 14" FHD. Incluye cargador tipo C.',
                'image_url' => 'https://images.unsplash.com/photo-1588872657578-7efd1f1555ed?auto=format&fit=crop&w=800&q=80',
                'stock' => 2,
                'available_stock' => 2,
                'status' => 'disponible',
                'physical_condition' => 'excelente',
                'location' => 'Módulo de Préstamos Edificio A planta baja',
                'acquisition_date' => '2024-02-15',
            ]
        );

        $lap2 = Equipment::firstOrCreate(
            ['inventory_code' => 'ACT-LAP-002'],
            [
                'category_id' => $catLaptops->id,
                'serial_number' => 'LEN-THK-99231',
                'name' => 'ThinkPad L14 Gen 2 Ryzen 5',
                'brand' => 'Lenovo',
                'model' => 'ThinkPad L14',
                'specifications' => 'AMD Ryzen 5 Pro, 16GB RAM, SSD 512GB, Cargador original de 65W.',
                'image_url' => 'https://images.unsplash.com/photo-1541807084-5c52b6b3adef?auto=format&fit=crop&w=800&q=80',
                'status' => 'prestado',
                'physical_condition' => 'bueno',
                'location' => 'Laboratorio de Cómputo 2',
                'acquisition_date' => '2024-05-10',
            ]
        );

        $lap3 = Equipment::firstOrCreate(
            ['inventory_code' => 'ACT-LAP-003'],
            [
                'category_id' => $catLaptops->id,
                'serial_number' => 'HP-PRO-44219',
                'name' => 'HP ProBook 450 G8',
                'brand' => 'HP',
                'model' => 'ProBook 450 G8',
                'specifications' => 'Intel Core i5, 8GB RAM, SSD 256GB.',
                'image_url' => 'https://images.unsplash.com/photo-1496181133206-80ce9b88a853?auto=format&fit=crop&w=800&q=80',
                'status' => 'en_mantenimiento',
                'physical_condition' => 'regular',
                'location' => 'Taller de Soporte Técnico',
                'acquisition_date' => '2023-08-20',
            ]
        );

        $proy1 = Equipment::firstOrCreate(
            ['inventory_code' => 'ACT-PROY-001'],
            [
                'category_id' => $catProyectores->id,
                'serial_number' => 'EPS-PWR-33104',
                'name' => 'Epson PowerLite E20 3400 Lumens',
                'brand' => 'Epson',
                'model' => 'PowerLite E20',
                'specifications' => '3400 Lúmenes, Resolución XGA, Entrada HDMI y VGA. Incluye cable HDMI, cable de poder y control remoto.',
                'image_url' => 'https://images.unsplash.com/photo-1517604931442-7e0c8ed2963c?auto=format&fit=crop&w=800&q=80',
                'status' => 'disponible',
                'physical_condition' => 'excelente',
                'location' => 'Módulo de Préstamos Edificio A planta baja',
                'acquisition_date' => '2024-01-20',
            ]
        );

        $proy2 = Equipment::firstOrCreate(
            ['inventory_code' => 'ACT-PROY-002'],
            [
                'category_id' => $catProyectores->id,
                'serial_number' => 'BENQ-MX-5601',
                'name' => 'BenQ MX560 4000 Lumens',
                'brand' => 'BenQ',
                'model' => 'MX560',
                'specifications' => '4000 Lúmenes DLP, Doble HDMI, bocina integrada 10W.',
                'image_url' => 'https://images.unsplash.com/photo-1574717024653-61fd2cf4d44d?auto=format&fit=crop&w=800&q=80',
                'status' => 'disponible',
                'physical_condition' => 'bueno',
                'location' => 'Módulo de Préstamos Edificio B',
                'acquisition_date' => '2024-03-12',
            ]
        );

        $router1 = Equipment::firstOrCreate(
            ['inventory_code' => 'ACT-RED-001'],
            [
                'category_id' => $catRedes->id,
                'serial_number' => 'CIS-ISR-1100X',
                'name' => 'Router Cisco ISR 1100 8 Puertos',
                'brand' => 'Cisco',
                'model' => 'ISR 1100',
                'specifications' => '8 puertos Gigabit Ethernet, Soporte VPN y OSPF para prácticas de telecomunicaciones.',
                'image_url' => 'https://images.unsplash.com/photo-1544197150-b99a580bb7a8?auto=format&fit=crop&w=800&q=80',
                'stock' => 1,
                'available_stock' => 1,
                'status' => 'disponible',
                'physical_condition' => 'excelente',
                'location' => 'Laboratorio de Redes - Estante 4',
                'acquisition_date' => '2023-11-05',
            ]
        );

        $cableHdmi = Equipment::firstOrCreate(
            ['inventory_code' => 'ACT-PER-HDMI-01'],
            [
                'category_id' => $catPerifericos->id,
                'serial_number' => 'HDMI-2M-LOTE-01',
                'name' => 'Cable HDMI Alta Velocidad 2m',
                'brand' => 'Ugreen',
                'model' => 'HD104',
                'specifications' => 'Cable HDMI 2.0 compatible con 4K para conexión entre laptop y cañón proyector.',
                'image_url' => 'https://images.unsplash.com/photo-1591488320449-011701bb6704?auto=format&fit=crop&w=800&q=80',
                'stock' => 5,
                'available_stock' => 5,
                'status' => 'disponible',
                'physical_condition' => 'excelente',
                'location' => 'Módulo de Préstamos Edificio A planta baja',
                'acquisition_date' => '2024-04-08',
            ]
        );

        $extraEquipment = [
            [
                'inventory_code' => 'ACT-PER-HDMI-18',
                'category_id' => $catPerifericos->id,
                'serial_number' => 'HDMI-18M-LOTE-02',
                'name' => 'Cable HDMI 1.8 m',
                'brand' => 'Ugreen',
                'model' => 'HD101-1.8M',
                'specifications' => 'Cable HDMI 2.0 de 1.8 metros para conexión rápida en aulas.',
                'image_url' => '/images/equipos/cable-hdmi-3m.jpeg',
                'stock' => 6,
                'available_stock' => 6,
                'status' => 'disponible',
                'physical_condition' => 'excelente',
                'location' => 'Módulo de Préstamos Edificio A planta baja',
                'acquisition_date' => '2024-05-10',
            ],
            [
                'inventory_code' => 'ACT-PER-HDMI-30',
                'category_id' => $catPerifericos->id,
                'serial_number' => 'HDMI-3M-LOTE-03',
                'name' => 'Cable HDMI 3m',
                'brand' => 'Genérico',
                'model' => '206-903',
                'specifications' => 'Cable HDMI de 3 metros con conectores chapados en oro para auditorio.',
                'image_url' => '/images/equipos/cable-hdmi-3m.jpeg',
                'stock' => 4,
                'available_stock' => 4,
                'status' => 'disponible',
                'physical_condition' => 'bueno',
                'location' => 'Módulo de Préstamos Edificio A planta baja',
                'acquisition_date' => '2024-05-10',
            ],
            [
                'inventory_code' => 'ACT-PER-HDMIVGA-01',
                'category_id' => $catPerifericos->id,
                'serial_number' => 'HDMIVGA-LOTE-01',
                'name' => 'Adaptador HDMI a VGA',
                'brand' => 'Ugreen',
                'model' => '40248',
                'specifications' => 'Convertidor activo HDMI a VGA con salida de audio 3.5 mm para proyectores.',
                'image_url' => '/images/equipos/adaptador-hdmi-vga.jpeg',
                'stock' => 5,
                'available_stock' => 5,
                'status' => 'disponible',
                'physical_condition' => 'excelente',
                'location' => 'Módulo de Préstamos Edificio A planta baja',
                'acquisition_date' => '2024-06-01',
            ],
            [
                'inventory_code' => 'ACT-PER-USB-16',
                'category_id' => $catPerifericos->id,
                'serial_number' => 'USB16-KING-01',
                'name' => 'Memoria USB 16 GB',
                'brand' => 'Kingston',
                'model' => 'DataTraveler Exodia 16GB',
                'specifications' => 'Unidad flash USB 3.2 Gen 1 de 16 GB para respaldo de prácticas.',
                'image_url' => '/images/equipos/memoria-usb-32gb.jpeg',
                'stock' => 10,
                'available_stock' => 10,
                'status' => 'disponible',
                'physical_condition' => 'excelente',
                'location' => 'Módulo de Préstamos Edificio A planta baja',
                'acquisition_date' => '2024-06-15',
            ],
            [
                'inventory_code' => 'ACT-PER-USB-32',
                'category_id' => $catPerifericos->id,
                'serial_number' => 'USB32-SAND-01',
                'name' => 'Memoria USB 32GB',
                'brand' => 'SanDisk',
                'model' => 'Ultra Flair 32GB',
                'specifications' => 'Unidad flash USB 3.0 de 32 GB con carcasa metálica.',
                'image_url' => '/images/equipos/memoria-usb-32gb.jpeg',
                'stock' => 8,
                'available_stock' => 8,
                'status' => 'disponible',
                'physical_condition' => 'excelente',
                'location' => 'Módulo de Préstamos Edificio A planta baja',
                'acquisition_date' => '2024-06-15',
            ],
            [
                'inventory_code' => 'ACT-PER-USB-64',
                'category_id' => $catPerifericos->id,
                'serial_number' => 'USB64-KING-01',
                'name' => 'Memoria USB 64 GB',
                'brand' => 'Kingston',
                'model' => 'DataTraveler Kyson 64GB',
                'specifications' => 'Unidad flash USB 3.2 de 64 GB alta velocidad para proyectos multimedia.',
                'image_url' => '/images/equipos/memoria-usb-32gb.jpeg',
                'stock' => 6,
                'available_stock' => 6,
                'status' => 'disponible',
                'physical_condition' => 'excelente',
                'location' => 'Módulo de Préstamos Edificio A planta baja',
                'acquisition_date' => '2024-07-02',
            ],
            [
                'inventory_code' => 'ACT-PER-DP-01',
                'category_id' => $catPerifericos->id,
                'serial_number' => 'DP-18M-LOTE-01',
                'name' => 'Cable DisplayPort 1.8 m',
                'brand' => 'Ugreen',
                'model' => 'DP102',
                'specifications' => 'Cable DisplayPort 1.4 compatible con 4K@60Hz para monitores de laboratorio.',
                'image_url' => '/images/equipos/cable-displayport.svg',
                'stock' => 4,
                'available_stock' => 4,
                'status' => 'disponible',
                'physical_condition' => 'excelente',
                'location' => 'Laboratorio de Cómputo B - Estante 2',
                'acquisition_date' => '2024-07-12',
            ],
            [
                'inventory_code' => 'ACT-PER-USBC-01',
                'category_id' => $catPerifericos->id,
                'serial_number' => 'USBC-2M-LOTE-01',
                'name' => 'Cable USB-C a USB-C',
                'brand' => 'Anker',
                'model' => 'PowerLine III',
                'specifications' => 'Cable USB-C a USB-C de 2 metros con soporte de carga rápida y transferencia de datos.',
                'image_url' => '/images/equipos/cable-usbc-usbc.jpeg',
                'stock' => 7,
                'available_stock' => 7,
                'status' => 'disponible',
                'physical_condition' => 'excelente',
                'location' => 'Módulo de Préstamos Edificio A planta baja',
                'acquisition_date' => '2024-08-01',
            ],
            [
                'inventory_code' => 'ACT-RED-RJ45-01',
                'category_id' => $catRedes->id,
                'serial_number' => 'RJ45-CAT6-LOTE-01',
                'name' => 'Cable de red RJ45',
                'brand' => 'Panduit',
                'model' => 'UTPSP3MY',
                'specifications' => 'Patch cord Ethernet Cat 6 de 3 metros para prácticas de redes y servidores.',
                'image_url' => '/images/equipos/cable-red-rj45.jpeg',
                'stock' => 12,
                'available_stock' => 12,
                'status' => 'disponible',
                'physical_condition' => 'excelente',
                'location' => 'Laboratorio de Redes - Estante 4',
                'acquisition_date' => '2024-08-15',
            ],
            [
                'inventory_code' => 'ACT-PER-HUB-01',
                'category_id' => $catPerifericos->id,
                'serial_number' => 'HUB-USBC-6EN1-01',
                'name' => 'Hub USB-C multipuerto',
                'brand' => 'Ugreen',
                'model' => 'CM512',
                'specifications' => 'Hub USB-C con salida HDMI 4K, 3 puertos USB 3.0, lector SD/TF y puerto Ethernet.',
                'image_url' => '/images/equipos/hub-usbc-multipuerto.jpeg',
                'stock' => 5,
                'available_stock' => 5,
                'status' => 'disponible',
                'physical_condition' => 'excelente',
                'location' => 'Módulo de Préstamos Edificio A planta baja',
                'acquisition_date' => '2024-09-01',
            ],
            [
                'inventory_code' => 'ACT-PER-EXT-01',
                'category_id' => $catPerifericos->id,
                'serial_number' => 'EXT-5M-USO-RUDO-01',
                'name' => 'Extensión Eléctrica Uso Rudo 5 m',
                'brand' => 'Volteck',
                'model' => '47052',
                'specifications' => 'Extensión eléctrica aterrizada de 5 metros con 3 contactos para aulas y eventos.',
                'image_url' => '/images/equipos/extension-electrica.svg',
                'stock' => 6,
                'available_stock' => 6,
                'status' => 'disponible',
                'physical_condition' => 'bueno',
                'location' => 'Módulo de Préstamos Edificio A planta baja',
                'acquisition_date' => '2024-09-10',
            ],
            [
                'inventory_code' => 'ACT-PER-PWR-01',
                'category_id' => $catPerifericos->id,
                'serial_number' => 'PWR-TREBOL-LOTE-01',
                'name' => 'Cable de Corriente para Laptop (Trébol)',
                'brand' => 'Genérico',
                'model' => '505-320',
                'specifications' => 'Cable de alimentación AC tipo trébol (C5) de 1.8 metros para cargadores de laptop.',
                'image_url' => '/images/equipos/cable-corriente-trebol.svg',
                'stock' => 8,
                'available_stock' => 8,
                'status' => 'disponible',
                'physical_condition' => 'excelente',
                'location' => 'Módulo de Préstamos Edificio A planta baja',
                'acquisition_date' => '2024-09-20',
            ],
            [
                'inventory_code' => 'ACT-PER-TEC-01',
                'category_id' => $catPerifericos->id,
                'serial_number' => 'TEC-USB-LOTE-01',
                'name' => 'Teclado USB',
                'brand' => 'Genérico',
                'model' => 'KB-104-USB',
                'specifications' => 'Teclado alámbrico USB en español para estaciones de cómputo y aulas.',
                'image_url' => '/images/equipos/teclado-usb.jpeg',
                'stock' => 6,
                'available_stock' => 6,
                'status' => 'disponible',
                'physical_condition' => 'excelente',
                'location' => 'Módulo de Préstamos Edificio A planta baja',
                'acquisition_date' => '2024-09-25',
            ],
        ];

        foreach ($extraEquipment as $equipData) {
            $item = Equipment::firstOrCreate(
                ['inventory_code' => $equipData['inventory_code']],
                $equipData
            );
            $item->update([
                'name' => $equipData['name'],
                'brand' => $equipData['brand'],
                'image_url' => $equipData['image_url'],
            ]);
        }

        // 3.1 Kits de préstamo de ejemplo (validados contra el stock de cada componente)
        $kitPresentacion = EquipmentKit::firstOrCreate(
            ['code' => 'KIT-PRES-001'],
            [
                'name' => 'Kit Presentación',
                'description' => 'Incluye cañón proyector y cable HDMI listos para conectar en aula o sala.',
                'is_active' => true,
            ]
        );
        if ($kitPresentacion->items()->count() === 0) {
            $kitPresentacion->items()->createMany([
                [
                    'label' => 'Cañón / Proyector',
                    'category_id' => $catProyectores->id,
                    'quantity' => 1,
                ],
                [
                    'label' => 'Cable HDMI',
                    'category_id' => $catPerifericos->id,
                    'match_keyword' => 'HDMI',
                    'quantity' => 1,
                ],
            ]);
        }

        $kitPresentacionCompleta = EquipmentKit::firstOrCreate(
            ['code' => 'KIT-COMP-001'],
            [
                'name' => 'Kit Presentación Completa',
                'description' => 'Paquete completo con laptop, cañón proyector y cable HDMI.',
                'is_active' => true,
            ]
        );
        if ($kitPresentacionCompleta->items()->count() === 0) {
            $kitPresentacionCompleta->items()->createMany([
                [
                    'label' => 'Laptop',
                    'category_id' => $catLaptops->id,
                    'quantity' => 1,
                ],
                [
                    'label' => 'Cañón / Proyector',
                    'category_id' => $catProyectores->id,
                    'quantity' => 1,
                ],
                [
                    'label' => 'Cable HDMI',
                    'category_id' => $catPerifericos->id,
                    'match_keyword' => 'HDMI',
                    'quantity' => 1,
                ],
            ]);
        }

        // 4. Préstamo de ejemplo activo
        $prestamoActivo = Loan::firstOrCreate(
            ['folio' => 'PRE-2026-0001'],
            [
                'user_id' => $docente->id,
                'authorized_by_id' => $encargadoPrestamos->id,
                'dispatched_by_id' => $encargadoPrestamos->id,
                'purpose' => 'Clase magistral de Programación Web y taller práctico.',
                'location_of_use' => 'Aula 204 - Edificio de Ingenierías',
                'request_date' => now()->subHours(3),
                'loan_date' => now()->subHours(2),
                'expected_return_date' => now()->addHours(3),
                'status' => 'entregado',
                'observations' => 'Se entregó equipo probado y funcionando correctamente con alumno presente.',
            ]
        );

        LoanItem::firstOrCreate(
            [
                'loan_id' => $prestamoActivo->id,
                'equipment_id' => $lap2->id,
            ],
            [
                'condition_on_loan' => 'bueno',
                'accessories_included' => 'Cargador Lenovo 65W, cable USB-C, funda protectora.',
                'notes_on_loan' => 'Presenta leve rayón en tapa exterior pero pantalla y teclado al 100%.',
            ]
        );

        // 5. Incidencia de ejemplo asignada al técnico de soporte
        $incidente = Incident::firstOrCreate(
            ['ticket_code' => 'INC-2026-0001'],
            [
                'equipment_id' => $lap3->id,
                'reported_by_id' => $encargadoActivos->id,
                'assigned_technician_id' => $tecnico->id,
                'title' => 'Falla en bisagra derecha y calentamiento excesivo en ventilador',
                'description' => 'El equipo presenta sobrecalentamiento después de 20 minutos de uso y la bisagra derecha hace crujido al cerrar la pantalla.',
                'type' => 'daño_fisico',
                'priority' => 'alta',
                'status' => 'en_reparacion',
                'diagnostic' => 'El ventilador requiere limpieza profunda y reemplazo de pasta térmica (Arctic MX-4). La bisagra requiere ajuste de tornillería y lubricación interna.',
                'solution_applied' => null,
                'estimated_cost' => 450.00,
                'reported_at' => now()->subDays(1),
            ]
        );

        IncidentLog::firstOrCreate(
            [
                'incident_id' => $incidente->id,
                'activity' => 'Diagnóstico y desarme en laboratorio técnico',
            ],
            [
                'technician_id' => $tecnico->id,
                'notes' => 'Se desarmó tapa inferior, pasta térmica reseca. Se procedió a limpieza con aire comprimido y alcohol isopropílico.',
                'status_before' => 'asignado',
                'status_after' => 'en_reparacion',
            ]
        );

        // 6. Bitácora de Auditoría Forense Inicial
        AuditLog::firstOrCreate(
            ['event_folio' => 'EVT-2026-INIT01'],
            [
                'user_id' => $admin->id,
                'entity_type' => 'Equipment',
                'entity_id' => $lap1->id,
                'action' => 'CREAR',
                'ip_address' => '192.168.1.10',
                'user_agent' => 'Mozilla/5.0 (X11; Linux x86_64)',
                'description' => 'Alta inicial de activo patrimonial ACT-LAP-001 (Dell Latitude 5420)',
                'diff_payload' => ['estado' => 'disponible'],
                'risk_level' => 'normal',
                'created_at' => now()->subDays(3),
            ]
        );

        AuditLog::firstOrCreate(
            ['event_folio' => 'EVT-2026-INIT02'],
            [
                'user_id' => $encargadoPrestamos->id,
                'entity_type' => 'Loan',
                'entity_id' => $prestamoActivo->id,
                'action' => 'PRESTAMO_ENTREGADO',
                'ip_address' => '192.168.1.25',
                'user_agent' => 'SIGA-Client-Web/1.0',
                'description' => 'Entrega en ventanilla de acta PRE-2026-0001 a ' . $docente->name,
                'diff_payload' => ['folio' => $prestamoActivo->folio, 'estatus' => 'entregado'],
                'risk_level' => 'normal',
                'created_at' => now()->subDays(2),
            ]
        );

        AuditLog::firstOrCreate(
            ['event_folio' => 'EVT-2026-INIT03'],
            [
                'user_id' => $encargadoActivos->id,
                'entity_type' => 'Incident',
                'entity_id' => $incidente->id,
                'action' => 'TICKET_CREADO',
                'ip_address' => '192.168.1.30',
                'user_agent' => 'SIGA-Client-Web/1.0',
                'description' => 'Apertura de orden de taller INC-2026-0001 por sobrecalentamiento y daño físico',
                'diff_payload' => ['ticket' => 'INC-2026-0001', 'prioridad' => 'alta'],
                'risk_level' => 'advertencia',
                'created_at' => now()->subDay(),
            ]
        );

        $refacciones = [
            [
                'nombre' => 'Unidad SSD NVMe 512 GB',
                'codigo' => 'SSD-NVME-512',
                'compatibilidad' => 'Laptops con ranura M.2 NVMe',
                'descripcion' => 'Unidad de almacenamiento para reemplazo o ampliación.',
                'stock' => 8,
                'estado' => 'activa',
            ],
            [
                'nombre' => 'Memoria SODIMM DDR4 16 GB',
                'codigo' => 'RAM-SODIMM-16',
                'compatibilidad' => 'Laptops con memoria DDR4 SODIMM',
                'descripcion' => 'Módulo de memoria para reparación o actualización.',
                'stock' => 10,
                'estado' => 'activa',
            ],
            [
                'nombre' => 'Ventilador para laptop',
                'codigo' => 'FAN-LAPTOP-001',
                'compatibilidad' => 'Dell Latitude y HP ProBook; verificar número de parte',
                'descripcion' => 'Ventilador de reemplazo para mantenimiento térmico.',
                'stock' => 4,
                'estado' => 'activa',
            ],
            [
                'nombre' => 'Pasta térmica 4 g',
                'codigo' => 'PASTA-TERM-4G',
                'compatibilidad' => 'Procesadores de laptops y equipos de escritorio',
                'descripcion' => 'Compuesto térmico para mantenimiento preventivo y correctivo.',
                'stock' => 12,
                'estado' => 'activa',
            ],
            [
                'inventory_code' => 'ACT-PER-TEC-01',
                'category_id' => $catPerifericos->id,
                'serial_number' => 'TEC-USB-LOTE-01',
                'name' => 'Teclado USB',
                'brand' => 'Genérico',
                'model' => 'KB-104-USB',
                'specifications' => 'Teclado alámbrico USB en español para estaciones de cómputo y aulas.',
                'image_url' => '/images/equipos/teclado-usb.jpeg',
                'stock' => 6,
                'available_stock' => 6,
                'status' => 'disponible',
                'physical_condition' => 'excelente',
                'location' => 'Módulo de Préstamos Edificio A planta baja',
                'acquisition_date' => '2024-09-25',
            ],
        ];

        DB::transaction(function () use ($admin, $refacciones): void {
            foreach ($refacciones as $datos) {
                $refaccion = Refaccion::firstOrCreate(
                    ['codigo' => $datos['codigo']],
                    $datos
                );

                if ($refaccion->wasRecentlyCreated && $refaccion->stock > 0) {
                    MovimientoRefaccion::create([
                        'refaccion_id' => $refaccion->id,
                        'user_id' => $admin->id,
                        'tipo' => 'entrada',
                        'cantidad' => $refaccion->stock,
                        'notas' => 'Existencia inicial de demostración',
                    ]);
                }
            }
        });
    }
}