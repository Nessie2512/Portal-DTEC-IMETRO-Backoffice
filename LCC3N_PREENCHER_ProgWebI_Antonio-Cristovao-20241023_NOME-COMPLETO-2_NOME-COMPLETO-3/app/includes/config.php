<?php
/**
 * Configuração central. Os valores vêm das variáveis de ambiente definidas
 * no docker-compose.yml (DB_HOST=db é o nome do serviço na rede Docker).
 */
declare(strict_types=1);

define('DB_HOST', getenv('DB_HOST') ?: 'db');
define('DB_NAME', getenv('DB_NAME') ?: 'portal_dtec');
define('DB_USER', getenv('DB_USER') ?: 'portal');
define('DB_PASS', getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : '');

define('SITE_NAME', 'DTEC — IMETRO');
define('SITE_FULL_NAME', 'Departamento de Tecnologias — IMETRO');

// Uploads de imagens (pasta montada como volume Docker)
define('UPLOAD_DIR', dirname(__DIR__) . '/imagens/uploads/');
define('UPLOAD_URL', '/imagens/uploads/');
define('UPLOAD_MAX_BYTES', 2 * 1024 * 1024);

// Sessão de administração: expira após 30 minutos de inatividade
define('ADMIN_IDLE_SECONDS', 1800);

// Dias da semana (1 = Segunda ... 6 = Sábado), usados nos horários
const DIAS_SEMANA = [
    1 => 'Segunda-feira', 2 => 'Terça-feira', 3 => 'Quarta-feira',
    4 => 'Quinta-feira', 5 => 'Sexta-feira', 6 => 'Sábado',
];

const ESTADOS_CANDIDATURA = [
    'pendente'   => 'Pendente',
    'em_analise' => 'Em análise',
    'aceite'     => 'Aceite',
    'rejeitada'  => 'Rejeitada',
];

const GRAUS = ['Licenciatura', 'Mestrado', 'Curso Livre'];
