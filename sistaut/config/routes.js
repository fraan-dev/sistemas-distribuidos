module.exports = app => {

    app.post('/usuarios/signin', app.api.usuarios.signin)
    app.post('/usuarios/signup', app.api.usuarios.signup)

    app.get('/usuarios/autenticacao', app.config.passport.initialize(), app.config.passport.authenticate(), (req, res) => {
        return res.json({ idusuario: req.user.idusuario })
    })

    app.post('/laboratorios/:laboratorio/disponibilidade', app.config.passport.initialize(), app.config.passport.authenticate(), app.api.laboratorios.disponibilidade)

}