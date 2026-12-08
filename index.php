<?php
$apiBaseUrl = "http://127.0.0.1:5000/chamados";
$mensagem = "";
$tipoMensagem = "";
$chamadoEdicao = null;

function chamarApi(string $metodo, string $url, ?array $dados = null): array
{
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $metodo);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);

    $headers = ["Accept: application/json"];
    if ($dados !== null) {
        $json = json_encode($dados, JSON_UNESCAPED_UNICODE);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $json);
        $headers[] = "Content-Type: application/json";
    }

    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    $resposta = curl_exec($ch);
    $erroCurl = curl_error($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($resposta === false) {
        return [
            "status" => 0,
            "body" => ["erro" => "Falha ao conectar com a API Flask: " . $erroCurl]
        ];
    }

    $decodificado = json_decode($resposta, true);
    return [
        "status" => $httpCode,
        "body" => is_array($decodificado) ? $decodificado : []
    ];
}

// Processamento de ações do formulário (POST, PUT, DELETE)
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $acao = $_POST["acao"] ?? "";

    if ($acao === "criar") {
        $payload = [
            "solicitante" => $_POST["solicitante"] ?? "",
            "descricao" => $_POST["descricao"] ?? "",
            "categoria" => $_POST["categoria"] ?? "",
            "data_abertura" => $_POST["data_abertura"] ?? date("Y-m-d"),
            "status" => $_POST["status"] ?? "Aberto"
        ];
        $res = chamarApi("POST", $apiBaseUrl, $payload);
        if ($res["status"] === 201) {
            $mensagem = $res["body"]["mensagem"] ?? "Chamado cadastrado!";
            $tipoMensagem = "sucesso";
        } else {
            $mensagem = $res["body"]["erro"] ?? "Erro ao cadastrar chamado.";
            $tipoMensagem = "erro";
        }
    } elseif ($acao === "atualizar") {
        $id = (int)($_POST["id"] ?? 0);
        $payload = [
            "solicitante" => $_POST["solicitante"] ?? "",
            "descricao" => $_POST["descricao"] ?? "",
            "categoria" => $_POST["categoria"] ?? "",
            "data_abertura" => $_POST["data_abertura"] ?? date("Y-m-d"),
            "status" => $_POST["status"] ?? "Aberto"
        ];
        $res = chamarApi("PUT", "{$apiBaseUrl}/{$id}", $payload);
        if ($res["status"] === 200) {
            $mensagem = $res["body"]["mensagem"] ?? "Chamado atualizado!";
            $tipoMensagem = "sucesso";
        } else {
            $mensagem = $res["body"]["erro"] ?? "Erro ao atualizar chamado.";
            $tipoMensagem = "erro";
        }
    } elseif ($acao === "excluir") {
        $id = (int)($_POST["id"] ?? 0);
        $res = chamarApi("DELETE", "{$apiBaseUrl}/{$id}");
        if ($res["status"] === 200) {
            $mensagem = $res["body"]["mensagem"] ?? "Chamado excluído!";
            $tipoMensagem = "sucesso";
        } else {
            $mensagem = $res["body"]["erro"] ?? "Erro ao excluir chamado.";
            $tipoMensagem = "erro";
        }
    }
}

// Consulta de chamado específico para edição (GET /chamados/{id})
if (isset($_GET["editar"])) {
    $idEditar = (int)$_GET["editar"];
    $resBusca = chamarApi("GET", "{$apiBaseUrl}/{$idEditar}");
    if ($resBusca["status"] === 200) {
        $chamadoEdicao = $resBusca["body"];
    } else {
        $mensagem = $resBusca["body"]["erro"] ?? "Chamado não encontrado para edição.";
        $tipoMensagem = "erro";
    }
}

// Listagem geral (GET /chamados)
$resLista = chamarApi("GET", $apiBaseUrl);
$chamados = [];
if ($resLista["status"] === 200) {
    $chamados = $resLista["body"];
} elseif ($mensagem === "") {
    $mensagem = $resLista["body"]["erro"] ?? "Não foi possível carregar os chamados.";
    $tipoMensagem = "erro";
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Gerenciamento de Chamados Técnicos</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f9; margin: 0; padding: 24px; color: #222; }
        .container { max-width: 980px; margin: 0 auto; background: #fff; padding: 24px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); }
        h1, h2 { margin-top: 0; color: #1b365d; }
        .alerta { padding: 12px 16px; border-radius: 6px; margin-bottom: 18px; }
        .sucesso { background: #e6f4ea; color: #137333; border: 1px solid #ceead6; }
        .erro { background: #fce8e6; color: #c5221f; border: 1px solid #f6aea9; }
        form.card { background: #f9fafb; padding: 16px; border: 1px solid #e1e4e8; border-radius: 6px; margin-bottom: 24px; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 12px; }
        label { display: block; font-size: 13px; font-weight: bold; margin-bottom: 4px; }
        input, select, textarea { width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        textarea { resize: vertical; min-height: 70px; }
        .acoes-form { margin-top: 12px; display: flex; gap: 10px; }
        button, .btn { padding: 8px 14px; border: none; border-radius: 4px; cursor: pointer; font-size: 14px; text-decoration: none; display: inline-block; }
        .btn-primary { background: #1b365d; color: #fff; }
        .btn-secondary { background: #6c757d; color: #fff; }
        .btn-warning { background: #e0a800; color: #111; }
        .btn-danger { background: #c5221f; color: #fff; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { padding: 10px; border-bottom: 1px solid #e1e4e8; text-align: left; font-size: 14px; }
        th { background: #1b365d; color: #fff; }
        .badge { padding: 4px 8px; border-radius: 12px; font-size: 12px; font-weight: bold; }
        .status-Aberto { background: #fdecea; color: #b71c1c; }
        .status-Em-andamento { background: #fff4e5; color: #b26a00; }
        .status-Concluído { background: #e6f4ea; color: #137333; }
    </style>
</head>
<body>
<div class="container">
    <h1>Sistema de Gerenciamento de Chamados Técnicos</h1>

    <?php if ($mensagem !== ""): ?>
        <div class="alerta <?= htmlspecialchars($tipoMensagem) ?>">
            <?= htmlspecialchars($mensagem) ?>
        </div>
    <?php endif; ?>

    <form method="POST" class="card">
        <h2><?= $chamadoEdicao ? "Editar Chamado #" . (int)$chamadoEdicao["id"] : "Novo Chamado" ?></h2>
        <input type="hidden" name="acao" value="<?= $chamadoEdicao ? "atualizar" : "criar" ?>">
        <?php if ($chamadoEdicao): ?>
            <input type="hidden" name="id" value="<?= (int)$chamadoEdicao["id"] ?>">
        <?php endif; ?>

        <div class="grid">
            <div>
                <label for="solicitante">Solicitante</label>
                <input type="text" id="solicitante" name="solicitante" required
                       value="<?= htmlspecialchars($chamadoEdicao["solicitante"] ?? "") ?>">
            </div>
            <div>
                <label for="categoria">Categoria</label>
                <select id="categoria" name="categoria" required>
                    <?php
                    $categorias = ["Equipamentos", "Sistemas", "Conectividade", "Outros"];
                    $catAtual = $chamadoEdicao["categoria"] ?? "";
                    foreach ($categorias as $cat):
                    ?>
                        <option value="<?= $cat ?>" <?= $catAtual === $cat ? "selected" : "" ?>><?= $cat ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="data_abertura">Data de Abertura</label>
                <input type="date" id="data_abertura" name="data_abertura" required
                       value="<?= htmlspecialchars($chamadoEdicao["data_abertura"] ?? date("Y-m-d")) ?>">
            </div>
            <div>
                <label for="status">Status</label>
                <select id="status" name="status" required>
                    <?php
                    $statuses = ["Aberto", "Em andamento", "Concluído"];
                    $stAtual = $chamadoEdicao["status"] ?? "Aberto";
                    foreach ($statuses as $st):
                    ?>
                        <option value="<?= $st ?>" <?= $stAtual === $st ? "selected" : "" ?>><?= $st ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div style="margin-top: 12px;">
            <label for="descricao">Descrição do Problema</label>
            <textarea id="descricao" name="descricao" required><?= htmlspecialchars($chamadoEdicao["descricao"] ?? "") ?></textarea>
        </div>

        <div class="acoes-form">
            <button type="submit" class="btn-primary">
                <?= $chamadoEdicao ? "Salvar Alterações" : "Cadastrar Chamado" ?>
            </button>
            <?php if ($chamadoEdicao): ?>
                <a href="index.php" class="btn btn-secondary">Cancelar</a>
            <?php endif; ?>
        </div>
    </form>

    <h2>Chamados Registrados</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Solicitante</th>
                <th>Categoria</th>
                <th>Descrição</th>
                <th>Data</th>
                <th>Status</th>
                <th>Ações</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($chamados)): ?>
            <tr><td colspan="7">Nenhum chamado cadastrado.</td></tr>
        <?php else: ?>
            <?php foreach ($chamados as $c): ?>
                <?php $classeStatus = "status-" . str_replace(" ", "-", $c["status"]); ?>
                <tr>
                    <td><?= (int)$c["id"] ?></td>
                    <td><?= htmlspecialchars($c["solicitante"]) ?></td>
                    <td><?= htmlspecialchars($c["categoria"]) ?></td>
                    <td><?= htmlspecialchars($c["descricao"]) ?></td>
                    <td><?= htmlspecialchars($c["data_abertura"]) ?></td>
                    <td><span class="badge <?= htmlspecialchars($classeStatus) ?>"><?= htmlspecialchars($c["status"]) ?></span></td>
                    <td>
                        <a href="?editar=<?= (int)$c["id"] ?>" class="btn btn-warning">Editar</a>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Excluir o chamado #<?= (int)$c['id'] ?>?');">
                            <input type="hidden" name="acao" value="excluir">
                            <input type="hidden" name="id" value="<?= (int)$c["id"] ?>">
                            <button type="submit" class="btn-danger">Excluir</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>
</body>
</html>