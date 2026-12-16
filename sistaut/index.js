const express = require("express")
const app = express()
//criar variavel aqui com express

const consign = require("consign")

const serverip = 'localhost'
//const serverip = '10.41.1.179'
const port = 3000

consign()
    .include('./config/passport.js')
    .include('./config/middlewares.js')
    .include('./api')
    .include('./config/routes.js')
    .into(app)


app.listen(port, serverip, () => {
    console.log('Back-End do SistAut Executando ...')
})
