-- =============================================================
-- Portal DTEC / IMETRO — esquema e dados de exemplo
-- Executado automaticamente pelo MySQL na 1.ª criação do volume
-- (montado em /docker-entrypoint-initdb.d/). A base de dados é criada
-- pelo contentor através de MYSQL_DATABASE.
-- Todos os conteúdos abaixo são FICTÍCIOS (apenas para testes).
-- =============================================================
SET NAMES utf8mb4;
SET time_zone = '+01:00';

CREATE TABLE IF NOT EXISTS admins (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome          VARCHAR(100) NOT NULL,
  email         VARCHAR(150) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  criado_em     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_admins_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS noticias (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  titulo          VARCHAR(200) NOT NULL,
  resumo          VARCHAR(300) NOT NULL,
  conteudo        TEXT NOT NULL,
  imagem          VARCHAR(120) DEFAULT NULL,
  publicada       TINYINT(1) NOT NULL DEFAULT 1,
  data_publicacao DATE NOT NULL,
  criado_em       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_noticias_pub (publicada, data_publicacao)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS eventos (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  titulo      VARCHAR(200) NOT NULL,
  descricao   TEXT NOT NULL,
  local       VARCHAR(150) NOT NULL,
  data_inicio DATETIME NOT NULL,
  data_fim    DATETIME DEFAULT NULL,
  imagem      VARCHAR(120) DEFAULT NULL,
  publicado   TINYINT(1) NOT NULL DEFAULT 1,
  criado_em   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_eventos_data (publicado, data_inicio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cursos (
  id                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome                 VARCHAR(150) NOT NULL,
  slug                 VARCHAR(160) NOT NULL,
  grau                 ENUM('Licenciatura','Mestrado','Curso Livre') NOT NULL DEFAULT 'Licenciatura',
  duracao_anos         TINYINT UNSIGNED NOT NULL DEFAULT 4,
  vagas                SMALLINT UNSIGNED NOT NULL DEFAULT 40,
  descricao            TEXT NOT NULL,
  objetivos            TEXT NOT NULL,
  saidas_profissionais TEXT NOT NULL,
  imagem               VARCHAR(120) DEFAULT NULL,
  ativo                TINYINT(1) NOT NULL DEFAULT 1,
  criado_em            TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_cursos_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS horarios (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  curso_id    INT UNSIGNED NOT NULL,
  ano         TINYINT UNSIGNED NOT NULL DEFAULT 1,
  dia_semana  TINYINT UNSIGNED NOT NULL COMMENT '1=Segunda ... 6=Sábado',
  hora_inicio TIME NOT NULL,
  hora_fim    TIME NOT NULL,
  disciplina  VARCHAR(120) NOT NULL,
  sala        VARCHAR(40) NOT NULL,
  PRIMARY KEY (id),
  KEY idx_horarios_curso (curso_id, ano, dia_semana, hora_inicio),
  CONSTRAINT fk_horarios_curso FOREIGN KEY (curso_id) REFERENCES cursos (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS candidaturas (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome            VARCHAR(120) NOT NULL,
  email           VARCHAR(150) NOT NULL,
  telefone        VARCHAR(30) NOT NULL,
  data_nascimento DATE NOT NULL,
  curso_id        INT UNSIGNED DEFAULT NULL,
  escolaridade    VARCHAR(60) NOT NULL,
  motivacao       TEXT NOT NULL,
  estado          ENUM('pendente','em_analise','aceite','rejeitada') NOT NULL DEFAULT 'pendente',
  criado_em       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_cand_estado (estado, criado_em),
  CONSTRAINT fk_cand_curso FOREIGN KEY (curso_id) REFERENCES cursos (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mensagens (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome      VARCHAR(120) NOT NULL,
  email     VARCHAR(150) NOT NULL,
  assunto   VARCHAR(150) NOT NULL,
  mensagem  TEXT NOT NULL,
  lida      TINYINT(1) NOT NULL DEFAULT 0,
  criado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------- SEED -------------------------------
-- Administrador de teste: admin@imetro.ao  /  Admin@2026   (ALTERAR antes de qualquer uso real)
INSERT INTO admins (nome, email, password_hash) VALUES
('Administrador DTEC', 'admin@imetro.ao', '$2y$10$pxCGMQpO0yKilX5DVjf1seaVtlvAdup0Vk67Ftct0ZdD0BGk9zRgy');

INSERT INTO cursos (nome, slug, grau, duracao_anos, vagas, descricao, objetivos, saidas_profissionais) VALUES
('Ciência da Computação', 'ciencia-da-computacao', 'Licenciatura', 4, 60,
 'Formação sólida em fundamentos da computação, engenharia de software, redes, bases de dados e desenvolvimento web, com forte componente prática de laboratório.',
 'Formar profissionais capazes de analisar, projetar e implementar sistemas de software fiáveis, seguros e escaláveis.\nDesenvolver o raciocínio algorítmico e a capacidade de resolver problemas complexos.\nPromover o trabalho em equipa e a ética profissional.',
 'Programador / Engenheiro de software\nAnalista de sistemas\nAdministrador de bases de dados\nEspecialista em redes e segurança\nInvestigador e docente'),
('Engenharia de Sistemas Informáticos', 'engenharia-de-sistemas-informaticos', 'Licenciatura', 4, 50,
 'Curso orientado para a conceção, integração e gestão de sistemas de informação em organizações públicas e privadas.',
 'Capacitar para o desenho de arquiteturas de sistemas e integração de serviços.\nAplicar boas práticas de gestão de projetos de TI.',
 'Arquiteto de sistemas\nGestor de projetos de TI\nConsultor de sistemas de informação'),
('Tecnologias de Redes e Telecomunicações', 'tecnologias-de-redes-e-telecomunicacoes', 'Licenciatura', 3, 40,
 'Formação em redes de computadores, comunicações de dados, administração de servidores e cibersegurança.',
 'Projetar, instalar e gerir infraestruturas de rede.\nAplicar políticas de segurança da informação.',
 'Administrador de redes\nTécnico de telecomunicações\nAnalista de cibersegurança'),
('Introdução ao Desenvolvimento Web', 'introducao-ao-desenvolvimento-web', 'Curso Livre', 1, 30,
 'Curso livre de curta duração: HTML5, CSS3, JavaScript e PHP para quem pretende iniciar-se na criação de sites dinâmicos.',
 'Criar páginas acessíveis e responsivas.\nConstruir pequenas aplicações PHP com base de dados.',
 'Programador web júnior\nFreelancer de criação de sites');

-- Horário do 1.º e 2.º anos de Ciência da Computação (dia: 1=Seg ... 6=Sáb)
INSERT INTO horarios (curso_id, ano, dia_semana, hora_inicio, hora_fim, disciplina, sala) VALUES
(1, 1, 1, '18:00', '19:30', 'Introdução à Programação', 'Lab. 1'),
(1, 1, 1, '19:40', '21:10', 'Matemática Discreta', 'Sala 12'),
(1, 1, 2, '18:00', '19:30', 'Arquitetura de Computadores', 'Sala 10'),
(1, 1, 3, '18:00', '19:30', 'Introdução à Programação', 'Lab. 1'),
(1, 1, 4, '18:00', '21:10', 'Álgebra Linear', 'Sala 12'),
(1, 1, 5, '18:00', '19:30', 'Comunicação Técnica', 'Sala 08'),
(1, 2, 1, '18:00', '19:30', 'Estruturas de Dados', 'Lab. 2'),
(1, 2, 2, '18:00', '19:30', 'Bases de Dados I', 'Lab. 2'),
(1, 2, 3, '19:40', '21:10', 'Programação Orientada a Objetos', 'Lab. 1'),
(1, 2, 4, '18:00', '19:30', 'Redes de Computadores I', 'Sala 11'),
(1, 2, 5, '18:00', '21:10', 'Programação Web I', 'Lab. 3'),
(2, 1, 1, '18:00', '19:30', 'Fundamentos de Sistemas de Informação', 'Sala 09'),
(2, 1, 3, '18:00', '21:10', 'Programação I', 'Lab. 1'),
(3, 1, 2, '18:00', '21:10', 'Fundamentos de Redes', 'Lab. 4'),
(3, 1, 4, '18:00', '19:30', 'Eletrónica Digital', 'Sala 07'),
(4, 1, 6, '08:30', '12:00', 'HTML, CSS e JavaScript', 'Lab. 3');

INSERT INTO noticias (titulo, resumo, conteudo, publicada, data_publicacao) VALUES
('Abertura das candidaturas para o ano letivo 2027', 'Já estão abertas as candidaturas aos cursos de licenciatura do Departamento de Tecnologias.', 'O Departamento de Tecnologias informa que o período de candidaturas ao ano letivo 2027 está aberto.\nOs interessados devem preencher o formulário online na página de Contactos e Inscrições e aguardar o contacto da secretaria académica.', 1, '2026-11-20'),
('Laboratório de Redes recebe novos equipamentos', 'O laboratório passa a contar com novos switches e routers para as aulas práticas.', 'Os novos equipamentos permitem simular topologias reais de redes empresariais e reforçam a componente prática dos cursos do departamento.', 1, '2026-11-10'),
('Estudantes de Ciência da Computação vencem hackathon interno', 'Equipa do 3.º ano apresentou uma solução de gestão de bibliotecas e conquistou o primeiro lugar.', 'A competição decorreu durante dois dias e envolveu dez equipas. O júri destacou a qualidade técnica e a usabilidade do projeto vencedor.', 1, '2026-10-28'),
('Calendário de exames do 1.º semestre', 'Consulte as datas e salas dos exames do primeiro semestre.', 'O calendário completo encontra-se disponível na secretaria e será publicado em breve neste portal.', 1, '2026-10-15'),
('Rascunho: Parceria com empresas locais', 'Notícia em rascunho (não visível no portal público).', 'Conteúdo em preparação.', 0, '2026-12-01');

INSERT INTO eventos (titulo, descricao, local, data_inicio, data_fim, publicado) VALUES
('Semana da Ciência da Computação', 'Palestras, workshops e demonstrações de projetos dos estudantes.', 'Auditório Principal', '2026-12-14 09:00:00', '2026-12-18 17:00:00', 1),
('Workshop: Segurança em Aplicações Web', 'Introdução prática às vulnerabilidades mais comuns (SQL Injection, XSS, CSRF) e como as prevenir.', 'Laboratório 3', '2027-01-20 15:00:00', '2027-01-20 18:00:00', 1),
('Sessão de esclarecimento para candidatos', 'Apresentação dos cursos, planos de estudo e processo de candidatura.', 'Sala 12', '2027-01-10 10:00:00', NULL, 1),
('Defesas de projetos finais do 1.º semestre', 'Apresentação pública dos projetos finais de Programação Web I.', 'Laboratório 3', '2026-11-25 09:00:00', '2026-11-25 13:00:00', 1);

INSERT INTO candidaturas (nome, email, telefone, data_nascimento, curso_id, escolaridade, motivacao, estado) VALUES
('Maria Fernanda Silva', 'maria.silva@example.com', '+244 923 000 001', '2005-03-14', 1, 'Ensino Médio concluído', 'Gosto de programação e quero construir uma carreira em desenvolvimento de software.', 'pendente'),
('João Manuel Pedro', 'joao.pedro@example.com', '+244 923 000 002', '2003-08-02', 3, 'Ensino Médio concluído', 'Tenho interesse em redes e segurança informática.', 'em_analise'),
('Ana Beatriz Costa', 'ana.costa@example.com', '+244 923 000 003', '2004-11-27', 2, 'Frequência universitária', 'Pretendo mudar de curso para a área de sistemas de informação.', 'aceite');

INSERT INTO mensagens (nome, email, assunto, mensagem, lida) VALUES
('Carlos Domingos', 'carlos.d@example.com', 'Propinas', 'Bom dia, gostaria de saber o valor das propinas do curso de Ciência da Computação.', 0),
('Luísa Gonçalves', 'luisa.g@example.com', 'Estágios', 'Existem protocolos de estágio com empresas para os finalistas?', 1);
