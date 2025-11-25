<?php
require_once 'config.php';
verificarLogin();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['abrir_chamado'])) {
    $titulo = $_POST['titulo'];
    $equipamento = $_POST['equipamento'];
    $local_equipamento = $_POST['local_equipamento'];
    $descricao = $_POST['descricao'];
    $id_solicitante = $_SESSION['usuario_id'];
    
    $sql = "INSERT INTO chamados (titulo, equipamento, local_equipamento, descricao, id_solicitante) 
            VALUES (:titulo, :equipamento, :local_equipamento, :descricao, :id_solicitante)";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':titulo', $titulo);
    $stmt->bindParam(':equipamento', $equipamento);
    $stmt->bindParam(':local_equipamento', $local_equipamento);
    $stmt->bindParam(':descricao', $descricao);
    $stmt->bindParam(':id_solicitante', $id_solicitante);
    
    if ($stmt->execute()) {
        $sucesso = "Chamado aberto com sucesso!";
        $_POST = array();
    } else {
        $erro = "Erro ao abrir chamado. Tente novamente.";
    }
}

$sql = "SELECT * FROM chamados WHERE id_solicitante = :id_solicitante ORDER BY data_abertura DESC";
$stmt = $pdo->prepare($sql);
$stmt->bindParam(':id_solicitante', $_SESSION['usuario_id']);
$stmt->execute();
$chamados = $stmt->fetchAll(PDO::FETCH_ASSOC);

$sql_stats = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'aberto' THEN 1 ELSE 0 END) as abertos,
                SUM(CASE WHEN status = 'em_analise' THEN 1 ELSE 0 END) as em_analise,
                SUM(CASE WHEN status = 'concluido' THEN 1 ELSE 0 END) as concluidos
              FROM chamados 
              WHERE id_solicitante = :id_solicitante";
$stmt_stats = $pdo->prepare($sql_stats);
$stmt_stats->bindParam(':id_solicitante', $_SESSION['usuario_id']);
$stmt_stats->execute();
$estatisticas = $stmt_stats->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Chamados - <?php echo $_SESSION['usuario_nome']; ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: #f5f7fa;
            color: #333;
        }
        
        .header {
            background: white;
            padding: 15px 30px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo {
            font-size: 24px;
            font-weight: bold;
            color: #667eea;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .btn {
            padding: 8px 15px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: background 0.3s;
        }
        
        .btn:hover {
            background: #5a6fd8;
        }
        
        .btn-secondary {
            background: #6c757d;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
        }
        
        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        .card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }
        
        h2 {
            margin-bottom: 20px;
            color: #2c3e50;
        }
        
        .stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-bottom: 25px;
        }
        
        .stat-card {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            border-left: 4px solid #667eea;
        }
        
        .stat-number {
            font-size: 28px;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #6c757d;
            font-size: 14px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #555;
        }
        
        input, textarea, select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        
        input:focus, textarea:focus, select:focus {
            border-color: #667eea;
            outline: none;
        }
        
        textarea {
            height: 100px;
            resize: vertical;
        }
        
        .chamados-list {
            display: grid;
            gap: 15px;
        }
        
        .chamado-item {
            background: #f8f9fa;
            border-left: 4px solid #667eea;
            padding: 15px;
            border-radius: 5px;
            transition: transform 0.2s;
        }
        
        .chamado-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .chamado-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            align-items: flex-start;
        }
        
        .chamado-titulo {
            font-weight: bold;
            color: #2c3e50;
            font-size: 18px;
        }
        
        .chamado-status {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
        }
        
        .status-aberto { 
            background: #ffeaa7; 
            color: #e17055; 
        }
        .status-em_analise { 
            background: #81ecec; 
            color: #00cec9; 
        }
        .status-concluido { 
            background: #55efc4; 
            color: #00b894; 
        }
        
        .chamado-detalhes {
            color: #666;
            font-size: 14px;
            margin-bottom: 10px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
        }
        
        .chamado-descricao {
            color: #555;
            line-height: 1.5;
            margin-bottom: 10px;
        }
        
        .chamado-solucao {
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px solid #ddd;
            background: #e8f5e8;
            padding: 10px;
            border-radius: 5px;
        }
        
        .success {
            background: #d4edda;
            color: #155724;
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
            border-left: 4px solid #28a745;
        }
        
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
            border-left: 4px solid #dc3545;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #6c757d;
        }
        
        .empty-state i {
            font-size: 48px;
            margin-bottom: 15px;
            color: #dee2e6;
        }
        
        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        
        @media (max-width: 768px) {
            .stats {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .chamado-header {
                flex-direction: column;
                gap: 10px;
            }
            
            .chamado-detalhes {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="logo">Sistema de Chamados</div>
        <div class="user-info">
            <span>Olá, <strong><?php echo $_SESSION['usuario_nome']; ?></strong></span>
            <?php if ($_SESSION['usuario_tipo'] == 'admin'): ?>
                <a href="dashboard.php" class="btn">Dashboard Admin</a>
            <?php endif; ?>
            <a href="logout.php" class="btn btn-secondary">Sair</a>
        </div>
    </div>
    
    <div class="container">
        <div class="card">
            <h2>Meus Chamados - Resumo</h2>
            <div class="stats">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $estatisticas['total']; ?></div>
                    <div class="stat-label">Total</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $estatisticas['abertos']; ?></div>
                    <div class="stat-label">Abertos</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $estatisticas['em_analise']; ?></div>
                    <div class="stat-label">Em Análise</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $estatisticas['concluidos']; ?></div>
                    <div class="stat-label">Concluídos</div>
                </div>
            </div>
        </div>
        
        <div class="card">
            <h2>Abrir Novo Chamado</h2>
            
            <?php if (isset($sucesso)): ?>
                <div class="success"><?php echo $sucesso; ?></div>
            <?php endif; ?>
            
            <?php if (isset($erro)): ?>
                <div class="error"><?php echo $erro; ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label for="titulo">Título do Problema:</label>
                    <input type="text" id="titulo" name="titulo" required 
                           value="<?php echo isset($_POST['titulo']) ? htmlspecialchars($_POST['titulo']) : ''; ?>"
                           placeholder="Ex: Computador não liga, Internet lenta, etc.">
                </div>
                
                <div class="form-group">
                    <label for="equipamento">Equipamento com Defeito:</label>
                    <input type="text" id="equipamento" name="equipamento" required 
                           value="<?php echo isset($_POST['equipamento']) ? htmlspecialchars($_POST['equipamento']) : ''; ?>"
                           placeholder="Ex: Computador, Projetor, Impressora, etc.">
                </div>
                
                <div class="form-group">
                    <label for="local_equipamento">Local do Equipamento:</label>
                    <input type="text" id="local_equipamento" name="local_equipamento" required 
                           value="<?php echo isset($_POST['local_equipamento']) ? htmlspecialchars($_POST['local_equipamento']) : ''; ?>"
                           placeholder="Ex: Sala 101, Laboratório de Informática, etc.">
                </div>
                
                <div class="form-group">
                    <label for="descricao">Descrição Detalhada do Problema:</label>
                    <textarea id="descricao" name="descricao" required 
                              placeholder="Descreva com detalhes o problema que está ocorrendo..."><?php echo isset($_POST['descricao']) ? htmlspecialchars($_POST['descricao']) : ''; ?></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="submit" name="abrir_chamado" class="btn">Abrir Chamado</button>
                    <button type="reset" class="btn btn-secondary">Limpar Campos</button>
                </div>
            </form>
        </div>
        
        <div class="card">
            <h2>Meus Chamados</h2>
            
            <div class="chamados-list">
                <?php if (count($chamados) > 0): ?>
                    <?php foreach ($chamados as $chamado): ?>
                        <div class="chamado-item">
                            <div class="chamado-header">
                                <div class="chamado-titulo"><?php echo htmlspecialchars($chamado['titulo']); ?></div>
                                <div class="chamado-status status-<?php echo $chamado['status']; ?>">
                                    <?php 
                                        $status_text = [
                                            'aberto' => 'Aberto',
                                            'em_analise' => 'Em Análise',
                                            'concluido' => 'Concluído'
                                        ];
                                        echo $status_text[$chamado['status']];
                                    ?>
                                </div>
                            </div>
                            
                            <div class="chamado-detalhes">
                                <div><strong>Equipamento:</strong> <?php echo htmlspecialchars($chamado['equipamento']); ?></div>
                                <div><strong>Local:</strong> <?php echo htmlspecialchars($chamado['local_equipamento']); ?></div>
                                <div><strong>Aberto em:</strong> <?php echo date('d/m/Y H:i', strtotime($chamado['data_abertura'])); ?></div>
                                <?php if ($chamado['status'] == 'concluido' && $chamado['data_conclusao']): ?>
                                    <div><strong>Concluído em:</strong> <?php echo date('d/m/Y H:i', strtotime($chamado['data_conclusao'])); ?></div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="chamado-descricao">
                                <?php echo nl2br(htmlspecialchars($chamado['descricao'])); ?>
                            </div>
                            
                            <?php if ($chamado['status'] == 'concluido' && !empty($chamado['servico_realizado'])): ?>
                                <div class="chamado-solucao">
                                    <strong>🔧 Serviço Realizado:</strong><br>
                                    <?php echo nl2br(htmlspecialchars($chamado['servico_realizado'])); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <div>📋</div>
                        <h3>Nenhum chamado encontrado</h3>
                        <p>Você ainda não abriu nenhum chamado. Use o formulário acima para reportar um problema.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>