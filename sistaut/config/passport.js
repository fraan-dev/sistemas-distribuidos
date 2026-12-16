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
        if (typeof payload.idusuario !== 'string' || payload.idusuario.trim() === '') {
            return done(null, false)
        }

        return done(null, { idusuario: payload.idusuario })
    })

    passport.use(strategy)

    return {
        initialize: () => passport.initialize(),
        authenticate: () => passport.authenticate('jwt', { session: false }),
    }
}