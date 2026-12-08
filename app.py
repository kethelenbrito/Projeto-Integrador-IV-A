from datetime import date
import sqlite3
from flask import Flask, jsonify, request

app = Flask(__name__)
DB_NAME = "chamados.db"
STATUS_VALIDOS = {"Aberto", "Em andamento", "Concluído"}


def conectar():
    conexao = sqlite3.connect(DB_NAME)
    conexao.row_factory = sqlite3.Row
    return conexao


def criar_banco():
    conexao = conectar()
    conexao.execute("""
        CREATE TABLE IF NOT EXISTS chamados (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            solicitante TEXT NOT NULL,
            descricao TEXT NOT NULL,
            categoria TEXT NOT NULL,
            data_abertura TEXT NOT NULL,
            status TEXT NOT NULL
        )
    """)
    conexao.commit()
    conexao.close()


# 1. GET /chamados - Listar todos os chamados
@app.route("/chamados", methods=["GET"])
def listar_chamados():
    conexao = conectar()
    chamados = conexao.execute("SELECT * FROM chamados ORDER BY id DESC").fetchall()
    conexao.close()
    return jsonify([dict(chamado) for chamado in chamados]), 200


# 2. GET /chamados/<id> - Consultar um chamado específico
@app.route("/chamados/<int:chamado_id>", methods=["GET"])
def buscar_chamado(chamado_id):
    conexao = conectar()
    chamado = conexao.execute(
        "SELECT * FROM chamados WHERE id = ?", (chamado_id,)
    ).fetchone()
    conexao.close()

    if chamado is None:
        return jsonify({"erro": "Chamado não encontrado."}), 404

    return jsonify(dict(chamado)), 200


# 3. POST /chamados - Cadastrar um novo chamado
@app.route("/chamados", methods=["POST"])
def criar_chamado():
    dados = request.get_json(silent=True)
    if not dados:
        return jsonify({"erro": "Corpo da requisição deve ser um JSON válido."}), 400

    solicitante = (dados.get("solicitante") or "").strip()
    descricao = (dados.get("descricao") or "").strip()
    categoria = (dados.get("categoria") or "").strip()
    data_abertura = (dados.get("data_abertura") or date.today().isoformat()).strip()
    status = (dados.get("status") or "Aberto").strip()

    if not solicitante or not descricao or not categoria:
        return jsonify({
            "erro": "Os campos 'solicitante', 'descricao' e 'categoria' são obrigatórios."
        }), 400

    if status not in STATUS_VALIDOS:
        return jsonify({
            "erro": f"Status inválido. Use um dos valores: {', '.join(STATUS_VALIDOS)}."
        }), 400

    conexao = conectar()
    cursor = conexao.execute(
        """
        INSERT INTO chamados (solicitante, descricao, categoria, data_abertura, status)
        VALUES (?, ?, ?, ?, ?)
        """,
        (solicitante, descricao, categoria, data_abertura, status),
    )
    novo_id = cursor.lastrowid
    conexao.commit()
    chamado_criado = conexao.execute(
        "SELECT * FROM chamados WHERE id = ?", (novo_id,)
    ).fetchone()
    conexao.close()

    return jsonify({
        "mensagem": "Chamado cadastrado com sucesso!",
        "chamado": dict(chamado_criado)
    }), 201


# 4. PUT /chamados/<id> - Atualizar um chamado existente
@app.route("/chamados/<int:chamado_id>", methods=["PUT"])
def atualizar_chamado(chamado_id):
    dados = request.get_json(silent=True)
    if not dados:
        return jsonify({"erro": "Corpo da requisição deve ser um JSON válido."}), 400

    conexao = conectar()
    existente = conexao.execute(
        "SELECT * FROM chamados WHERE id = ?", (chamado_id,)
    ).fetchone()

    if existente is None:
        conexao.close()
        return jsonify({"erro": "Chamado não encontrado."}), 404

    solicitante = (dados.get("solicitante") or existente["solicitante"]).strip()
    descricao = (dados.get("descricao") or existente["descricao"]).strip()
    categoria = (dados.get("categoria") or existente["categoria"]).strip()
    data_abertura = (dados.get("data_abertura") or existente["data_abertura"]).strip()
    status = (dados.get("status") or existente["status"]).strip()

    if not solicitante or not descricao or not categoria:
        conexao.close()
        return jsonify({
            "erro": "Os campos 'solicitante', 'descricao' e 'categoria' não podem ficar vazios."
        }), 400

    if status not in STATUS_VALIDOS:
        conexao.close()
        return jsonify({
            "erro": f"Status inválido. Use um dos valores: {', '.join(STATUS_VALIDOS)}."
        }), 400

    conexao.execute(
        """
        UPDATE chamados
        SET solicitante = ?, descricao = ?, categoria = ?, data_abertura = ?, status = ?
        WHERE id = ?
        """,
        (solicitante, descricao, categoria, data_abertura, status, chamado_id),
    )
    conexao.commit()
    atualizado = conexao.execute(
        "SELECT * FROM chamados WHERE id = ?", (chamado_id,)
    ).fetchone()
    conexao.close()

    return jsonify({
        "mensagem": "Chamado atualizado com sucesso!",
        "chamado": dict(atualizado)
    }), 200


# 5. DELETE /chamados/<id> - Excluir um chamado
@app.route("/chamados/<int:chamado_id>", methods=["DELETE"])
def excluir_chamado(chamado_id):
    conexao = conectar()
    existente = conexao.execute(
        "SELECT * FROM chamados WHERE id = ?", (chamado_id,)
    ).fetchone()

    if existente is None:
        conexao.close()
        return jsonify({"erro": "Chamado não encontrado."}), 404

    conexao.execute("DELETE FROM chamados WHERE id = ?", (chamado_id,))
    conexao.commit()
    conexao.close()

    return jsonify({"mensagem": f"Chamado #{chamado_id} excluído com sucesso!"}), 200


if __name__ == "__main__":
    criar_banco()
    app.run(host="127.0.0.1", port=5000, debug=True)