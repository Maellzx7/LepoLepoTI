CREATE DATABASE IF NOT EXISTS sistema_chamados_ti;
USE sistema_chamados_ti;

CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    senha VARCHAR(255) NOT NULL,
    tipo ENUM('solicitante', 'admin') DEFAULT 'solicitante',
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE chamados (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(200) NOT NULL,
    equipamento VARCHAR(100) NOT NULL,
    local_equipamento VARCHAR(100) NOT NULL,
    descricao TEXT,
    status ENUM('aberto', 'em_analise', 'concluido') DEFAULT 'aberto',
    data_abertura TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    data_conclusao TIMESTAMP NULL,
    id_solicitante INT,
    id_admin_responsavel INT NULL,
    servico_realizado TEXT,
    FOREIGN KEY (id_solicitante) REFERENCES usuarios(id),
    FOREIGN KEY (id_admin_responsavel) REFERENCES usuarios(id)
);

CREATE VIEW vw_chamados_detalhados AS
SELECT 
    c.id,
    c.titulo,
    c.equipamento,
    c.local_equipamento,
    c.descricao,
    c.status,
    c.data_abertura,
    c.data_conclusao,
    c.servico_realizado,
    s.nome AS nome_solicitante,
    s.email AS email_solicitante,
    a.nome AS nome_admin_responsavel
FROM chamados c
LEFT JOIN usuarios s ON c.id_solicitante = s.id
LEFT JOIN usuarios a ON c.id_admin_responsavel = a.id;

DELIMITER //
CREATE PROCEDURE sp_atualizar_status_chamado(
    IN p_id_chamado INT,
    IN p_novo_status ENUM('aberto', 'em_analise', 'concluido'),
    IN p_id_admin INT,
    IN p_servico_realizado TEXT
)
BEGIN
    UPDATE chamados 
    SET 
        status = p_novo_status,
        id_admin_responsavel = p_id_admin,
        servico_realizado = p_servico_realizado,
        data_conclusao = IF(p_novo_status = 'concluido', NOW(), NULL)
    WHERE id = p_id_chamado;
END //
DELIMITER ;

DELIMITER //
CREATE TRIGGER tg_chamado_concluido
BEFORE UPDATE ON chamados
FOR EACH ROW
BEGIN
    IF NEW.status = 'concluido' AND OLD.status != 'concluido' THEN
        SET NEW.data_conclusao = NOW();
    END IF;
END //
DELIMITER ;

INSERT INTO usuarios (nome, email, senha, tipo) VALUES 
('Administrador', 'admin@escola.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

