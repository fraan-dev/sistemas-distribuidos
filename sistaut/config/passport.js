const { authSecret } = require('../.env')
const passport = require('passport')
const passportJwt = require('passport-jwt')
const { Strategy, ExtractJwt } = passportJwt

module.exports = app => {
    const params = {
        secretOrKey: authSecret,
        jwtFromRequest: ExtractJwt.fromAuthHeaderAsBearerToken(),
    }
   
    const strategy = new Strategy(params, (payload, done) => {
        if (typeof payload.idusuario !== 'string' || !/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i.test(payload.idusuario) ||
            !Number.isInteger(payload.exp)) {
            return done(null, false)
        }

        console.log('autenticacao')
        console.log('Token válido.')
        console.log('ID do usuário autenticado:', payload.idusuario)
        return done(null, { idusuario: payload.idusuario })
    })

    passport.use(strategy)

    return {
        initialize: () => passport.initialize(),
        authenticate: () => passport.authenticate('jwt', { session: false }),
    }
}