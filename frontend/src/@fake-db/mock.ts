import axios from 'axios'
import MockAdapter from 'axios-mock-adapter'

/**
 * Cliente Axios só para o mock JWT do template.
 * Nunca aplicar MockAdapter no `axios` padrão: `axios.create()` (ex.: API Laravel)
 * herdaria adapters inválidos e quebraria com "originalAdapter is not a function".
 */
export const authMockClient = axios.create()

const mock = new MockAdapter(authMockClient)

export default mock
