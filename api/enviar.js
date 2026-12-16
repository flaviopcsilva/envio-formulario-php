import nodemailer from "nodemailer";

const CIDADES = {
  sao_paulo: "São Paulo",
  rio_de_janeiro: "Rio de Janeiro",
  belo_horizonte: "Belo Horizonte",
  curitiba: "Curitiba",
  porto_alegre: "Porto Alegre",
};

const SEXOS = {
  masculino: "Masculino",
  feminino: "Feminino",
};

const TEMAS = {
  historia: "História e personagens",
  curiosidades: "Curiosidades e bastidores",
  eventos: "Eventos e lançamentos",
};

function escapeHtml(str = "") {
  return String(str)
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;");
}

function limparEnv(valor = "") {
  return String(valor)
    .trim()
    .replace(/^["']|["']$/g, "");
}

export default async function handler(req, res) {
  if (req.method !== "POST") {
    return res.status(405).json({ error: "Método não permitido." });
  }

  const mailUser = limparEnv(process.env.MAIL_USERNAME);
  const mailPass = limparEnv(process.env.MAIL_PASSWORD).replace(/\s+/g, "");
  const mailTo = limparEnv(process.env.MAIL_TO) || mailUser;

  if (!mailUser || !mailPass) {
    console.error("Variáveis MAIL_USERNAME ou MAIL_PASSWORD não configuradas.");
    return res
      .status(500)
      .json({ error: "Configuração de e-mail incompleta no servidor." });
  }

  const {
    nome = "",
    email = "",
    sexo = "",
    cidade = "",
    idade = "",
    mensagem = "",
    temas = [],
  } = req.body || {};

  const nomeLimpo = String(nome).trim();
  const emailLimpo = String(email).trim();
  const idadeNum = Number(idade);
  const emailValido = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailLimpo);

  const erros = [];
  if (!nomeLimpo) erros.push("O campo Nome é obrigatório.");
  if (!emailValido) erros.push("Informe um e-mail válido.");
  if (!SEXOS[sexo]) erros.push("Selecione um sexo válido.");
  if (!CIDADES[cidade]) erros.push("Selecione uma cidade válida.");
  if (!Number.isInteger(idadeNum) || idadeNum < 1 || idadeNum > 120) {
    erros.push("Informe uma idade entre 1 e 120.");
  }

  if (erros.length > 0) {
    return res.status(400).json({ error: erros.join(" ") });
  }

  const listaTemas = Array.isArray(temas) ? temas : temas ? [temas] : [];
  const temasTexto =
    listaTemas.length > 0
      ? listaTemas.map((t) => TEMAS[t] || t).join(", ")
      : "Nenhum selecionado";
  const mensagemTexto = String(mensagem).trim() || "(Não informada)";

  const transporter = nodemailer.createTransport({
    host: "smtp.gmail.com",
    port: 587,
    secure: false, // STARTTLS na porta 587
    auth: {
      user: mailUser,
      pass: mailPass,
    },
  });

  try {
    await transporter.sendMail({
      from: `"Harry Potter Fã" <${mailUser}>`,
      to: "flaviopcfake@gmail.com",
      cc: `"${nomeLimpo}" <${emailLimpo}>`,
      replyTo: `"${nomeLimpo}" <${emailLimpo}>`,
      subject: `Novo cadastro de fã: ${nomeLimpo}`,
      text: [
        "Novo envio - Harry Potter Fã",
        `Nome: ${nomeLimpo}`,
        `Email: ${emailLimpo}`,
        `Sexo: ${SEXOS[sexo]}`,
        `Cidade: ${CIDADES[cidade]}`,
        `Idade: ${idadeNum}`,
        `Temas de interesse: ${temasTexto}`,
        `Sugestões:\n${mensagemTexto}`,
      ].join("\n"),
      html: `
        <h2>Novo envio - Harry Potter Fã</h2>
        <p><strong>Nome:</strong> ${escapeHtml(nomeLimpo)}</p>
        <p><strong>Email:</strong> ${escapeHtml(emailLimpo)}</p>
        <p><strong>Sexo:</strong> ${escapeHtml(SEXOS[sexo])}</p>
        <p><strong>Cidade:</strong> ${escapeHtml(CIDADES[cidade])}</p>
        <p><strong>Idade:</strong> ${escapeHtml(String(idadeNum))}</p>
        <p><strong>Temas de interesse:</strong> ${escapeHtml(temasTexto)}</p>
        <p><strong>Sugestões:</strong><br>${escapeHtml(mensagemTexto).replace(/\n/g, "<br>")}</p>
      `,
    });

    return res
      .status(200)
      .json({ ok: true, message: "Dados enviados por e-mail com sucesso!" });
  } catch (err) {
    console.error("Erro ao enviar e-mail:", err);
    return res
      .status(500)
      .json({ error: "Não foi possível enviar o e-mail no momento." });
  }
}
