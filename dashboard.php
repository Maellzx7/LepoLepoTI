<?php
require_once 'config.php';
verificarLogin();
verificarAdmin();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['atualizar_chamado'])) {
    $id_chamado = $_POST['id_chamado'];
    $status = $_POST['status'];
    $servico_realizado = $_POST['servico_realizado'];
    $id_admin = $_SESSION['usuario_id'];
    
    $sql = "CALL sp_atualizar_status_chamado(:id_chamado, :status, :id_admin, :servico_realizado)";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':id_chamado', $id_chamado);
    $stmt->bindParam(':status', $status);
    $stmt->bindParam(':id_admin', $id_admin);
    $stmt->bindParam(':servico_realizado', $servico_realizado);
    
    if ($stmt->execute()) {
        $sucesso = "Chamado atualizado com sucesso!";
    } else {
        $erro = "Erro ao atualizar chamado. Tente novamente.";
    }
}

$sql = "SELECT * FROM vw_chamados_detalhados ORDER BY 
        CASE status 
            WHEN 'aberto' THEN 1 
            WHEN 'em_analise' THEN 2 
            WHEN 'concluido' THEN 3 
        END, data_abertura DESC";
$stmt = $pdo->query($sql);
$chamados = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Sistema de Chamados</title>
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
        
        .container {
            max-width: 1400px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        .stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            text-align: center;
        }
        
        .stat-number {
            font-size: 36px;
            font-weight: bold;
            margin-bottom: 10px;
        }
        
        .stat-aberto { color: #e17055; }
        .stat-analise { color: #00cec9; }
        .stat-concluido { color: #00b894; }
        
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
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        
        th {
            background: #f8f9fa;
            font-weight: 600;
            color: #555;
        }
        
        tr:hover {
            background: #f8f9fa;
        }
        
        .status {
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .status-aberto { background: #ffeaa7; color: #e17055; }
        .status-em_analise { background: #81ecec; color: #00cec9; }
        .status-concluido { background: #55efc4; color: #00b894; }
        
        .btn-small {
            padding: 5px 10px;
            font-size: 14px;
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }
        
        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 10px;
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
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
        }
        
        textarea {
            height: 120px;
            resize: vertical;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .close {
            font-size: 24px;
            cursor: pointer;
            color: #999;
        }
        
        .close:hover {
            color: #333;
        }
        
        .success {
            background: #d4edda;
            color: #155724;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 15px;
        }
        
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="logo">Sistema de Chamados - Admin</div>
        <div class="user-info">
            <span>Olá, <?php echo $_SESSION['usuario_nome']; ?></span>
            <a href="index.php" class="btn">Área do Usuário</a>
            <a href="logout.php" class="btn">Sair</a>
        </div>
    </div>
    
    <div class="container">
        <?php if (isset($sucesso)): ?>
            <div class="success"><?php echo $sucesso; ?></div>
        <?php endif; ?>
        
        <?php if (isset($erro)): ?>
            <div class="error"><?php echo $erro; ?></div>
        <?php endif; ?>
        
        <div class="stats">
            <?php
            $abertos = array_filter($chamados, function($c) { return $c['status'] == 'aberto'; });
            $analise = array_filter($chamados, function($c) { return $c['status'] == 'em_analise'; });
            $concluidos = array_filter($chamados, function($c) { return $c['status'] == 'concluido'; });
            ?>
            
            <div class="stat-card">
                <div class="stat-number stat-aberto"><?php echo count($abertos); ?></div>
                <div>Chamados Abertos</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-number stat-analise"><?php echo count($analise); ?></div>
                <div>Em Análise</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-number stat-concluido"><?php echo count($concluidos); ?></div>
                <div>Concluídos</div>
            </div>
        </div>
        
        <div class="card">
            <h2>Todos os Chamados</h2>
            
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Título</th>
                        <th>Solicitante</th>
                        <th>Equipamento</th>
                        <th>Local</th>
                        <th>Data Abertura</th>
                        <th>Status</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($chamados as $chamado): ?>
                        <tr>
                            <td><?php echo $chamado['id']; ?></td>
                            <td><?php echo $chamado['titulo']; ?></td>
                            <td><?php echo $chamado['nome_solicitante']; ?></td>
                            <td><?php echo $chamado['equipamento']; ?></td>
                            <td><?php echo $chamado['local_equipamento']; ?></td>
                            <td><?php echo date('d/m/Y H:i', strtotime($chamado['data_abertura'])); ?></td>
                            <td>
                                <span class="status status-<?php echo $chamado['status']; ?>">
                                    <?php 
                                        $status_text = [
                                            'aberto' => 'Aberto',
                                            'em_analise' => 'Em Análise',
                                            'concluido' => 'Concluído'
                                        ];
                                        echo $status_text[$chamado['status']];
                                    ?>
                                </span>
                            </td>
                            <td>
                                <button class="btn btn-small" onclick="abrirModal(<?php echo htmlspecialchars(json_encode($chamado)); ?>)">
                                    Gerenciar
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <div id="modalChamado" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Gerenciar Chamado</h2>
                <span class="close" onclick="fecharModal()">&times;</span>
            </div>
            
            <form method="POST" id="formChamado">
                <input type="hidden" name="id_chamado" id="id_chamado">
                
                <div class="form-group">
                    <label>Título:</label>
                    <input type="text" id="modal_titulo" readonly>
                </div>
                
                <div class="form-group">
                    <label>Solicitante:</label>
                    <input type="text" id="modal_solicitante" readonly>
                </div>
                
                <div class="form-group">
                    <label>Equipamento:</label>
                    <input type="text" id="modal_equipamento" readonly>
                </div>
                
                <div class="form-group">
                    <label>Local:</label>
                    <input type="text" id="modal_local" readonly>
                </div>
                
                <div class="form-group">
                    <label>Descrição:</label>
                    <textarea id="modal_descricao" readonly></textarea>
                </div>
                
                <div class="form-group">
                    <label for="status">Status:</label>
                    <select name="status" id="status" required>
                        <option value="aberto">Aberto</option>
                        <option value="em_analise">Em Análise</option>
                        <option value="concluido">Concluído</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="servico_realizado">Serviço Realizado:</label>
                    <textarea name="servico_realizado" id="servico_realizado" placeholder="Descreva o serviço realizado para solucionar o problema..."></textarea>
                </div>
                
                <button type="submit" name="atualizar_chamado" class="btn">Atualizar Chamado</button>
            </form>
        </div>
    </div>
    
    <script>
        function abrirModal(chamado) {
            document.getElementById('id_chamado').value = chamado.id;
            document.getElementById('modal_titulo').value = chamado.titulo;
            document.getElementById('modal_solicitante').value = chamado.nome_solicitante;
            document.getElementById('modal_equipamento').value = chamado.equipamento;
            document.getElementById('modal_local').value = chamado.local_equipamento;
            document.getElementById('modal_descricao').value = chamado.descricao;
            document.getElementById('status').value = chamado.status;
            document.getElementById('servico_realizado').value = chamado.servico_realizado || '';
            
            document.getElementById('modalChamado').style.display = 'flex';
        }
        
        function fecharModal() {
            document.getElementById('modalChamado').style.display = 'none';
        }
        
        window.onclick = function(event) {
            const modal = document.getElementById('modalChamado');
            if (event.target == modal) {
                fecharModal();
            }
        }
    </script>
</body>
</html>