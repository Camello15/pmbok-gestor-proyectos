// Spec 011 · prueba de carga corta para el entorno efímero de cada PR.
// Uso: k6 run -e BASE_URL=http://localhost:8000 observability/k6/smoke-load.js
import http from 'k6/http';
import { check, sleep } from 'k6';

const BASE_URL = __ENV.BASE_URL || 'http://localhost:8000';
const MANAGERS = ['ana@demo.test', 'luis@demo.test', 'maria@demo.test'];

export const options = {
    stages: [
        { duration: '10s', target: 10 },
        { duration: '30s', target: 10 },
        { duration: '5s', target: 0 },
    ],
    thresholds: {
        http_req_failed: ['rate<0.05'],
        http_req_duration: ['p(95)<1500'],
    },
};

function login() {
    const page = http.get(`${BASE_URL}/login`);
    const token = (page.body.match(/name="_token" value="([^"]+)"/) || [])[1];
    const email = MANAGERS[__VU % MANAGERS.length];
    const res = http.post(`${BASE_URL}/login`, { _token: token, email, password: 'password' });
    check(res, { 'login correcto': (r) => r.status === 200 && r.url.indexOf('/login') === -1 });
}

export default function () {
    // Cada usuario virtual inicia sesión una sola vez; la cookie de sesión se conserva.
    if (__ITER === 0) {
        login();
    }

    const status = http.get(`${BASE_URL}/estado`, { headers: { Accept: 'application/json' } });
    check(status, { 'estado 200': (r) => r.status === 200 });

    const home = http.get(`${BASE_URL}/`);
    check(home, { 'inicio 200': (r) => r.status === 200 });

    const list = http.get(`${BASE_URL}/proyectos`);
    check(list, { 'portafolio 200': (r) => r.status === 200 });

    sleep(0.5);
}
