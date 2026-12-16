const bcrypt = require('bcrypt-nodejs')
const jwt = require('jwt-simple')
const { authSecret } = require('../.env')
const fs = require('fs')
const path = require('path')
const { randomUUID } = require('crypto')

module.exports = app => {
    const arquivo = path.join(__dirname, '../data/usuarios.json')
    fs.mkdirSync(path.dirname(arquivo), { recursive: true })
    if (!fs.existsSync(arquivo)) {
        fs.writeFileSync(arquivo, '[]\n', { flag: 'wx', mode: 0o600 })
    }

    const lerUsuarios = () => JSON.parse(fs.readFileSync(arquivo, 'utf8'))

    const erro = (res, status, mensagem) => {
        return res.status(status).json({ msg: '', msg_erro: mensagem, num_erro: 1, res: null })
    }

    const obterHash = (senha, callback) => {
        bcrypt.genSalt(10, (err, salt) => {
            if (err) return callback(err)
            bcrypt.hash(senha, salt, null, callback)
        })
    }

    const signup = (req, res) => {
        console.log('signup')
        const { nome, email, senha, confirmarSenha } = req.body || {}
        if (typeof nome !== 'string' || !nome.trim() || nome.length > 255 ||
            typeof email !== 'string' || email.length > 254 || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.trim()) ||
            typeof senha !== 'string' || senha.length < 6 || Buffer.byteLength(senha) > 72) {
            return erro(res, 400, 'Informe nome, e-mail e senha válidos.')
        }
        if (senha !== confirmarSenha) {
            return erro(res, 400, 'As senhas não coincidem.')
        }

        obterHash(senha, (err, hash) => {
            if (err) return erro(res, 500, 'Não foi possível cadastrar o usuário.')

            const usuario = { idusuario: randomUUID(), nome: nome.trim(), email: email.trim().toLowerCase() }
            try {
                // Ler e gravar sem pausas após o bcrypt evita cadastros simultâneos duplicados.
                const usuarios = lerUsuarios()
                if (usuarios.some(user => user.email === usuario.email)) {
                    return erro(res, 409, 'E-mail já cadastrado.')
                }
                usuarios.push({ ...usuario, senha: hash })
                fs.writeFileSync(arquivo + '.tmp', JSON.stringify(usuarios, null, 2) + '\n', { mode: 0o600 })
                fs.renameSync(arquivo + '.tmp', arquivo)
            } catch {
                return erro(res, 500, 'Não foi possível salvar o cadastro.')
            }

            console.log('Usuário cadastrado com sucesso.')
            return res.status(201).json({
                msg: 'Cadastro realizado com sucesso.', msg_erro: '', num_erro: 0, res: usuario
            })
        })
    }

    const signin = (req, res) => {
        console.log('signin')
        const { email, senha } = req.body || {}
        if (typeof email !== 'string' || !email.trim() ||
            typeof senha !== 'string' || !senha || Buffer.byteLength(senha) > 72) {
            return erro(res, 400, 'Dados incompletos ou inválidos.')
        }

        let user
        try {
            user = lerUsuarios().find(usuario => usuario.email === email.trim().toLowerCase())
        } catch {
            return erro(res, 500, 'Não foi possível consultar os usuários.')
        }
        if (!user) return erro(res, 401, 'E-mail ou senha incorretos.')

        bcrypt.compare(senha, user.senha, (err, isMatch) => {
            if (err || !isMatch) return erro(res, 401, 'E-mail ou senha incorretos.')

            const payload = { idusuario: user.idusuario, exp: Math.floor(Date.now() / 1000) + 3600 }
            const token = jwt.encode(payload, authSecret)
            console.log('ID do usuário:', user.idusuario)
            if (process.env.SISTAUT_DEMO === '1' && user.email.endsWith('.invalid') &&
                ['127.0.0.1', '::1', '::ffff:127.0.0.1'].includes(req.socket.remoteAddress)) {
                console.log('Hash bcrypt:', user.senha)
            }
            return res.json({
                msg: 'Autenticação realizada com sucesso.',
                msg_erro: '',
                num_erro: 0,
                res: { idusuario: user.idusuario, nome: user.nome, email: user.email, token }
            })
        })
    }

    return { signin, signup }
}
