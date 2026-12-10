import http from 'k6/http';
import { check } from 'k6';

const baseUrl = __ENV.BASE_URL;
const deviceTokens = (__ENV.DEVICE_TOKENS || '').split(',').filter(Boolean);

if (!baseUrl || deviceTokens.length === 0) {
    throw new Error('Set BASE_URL and DEVICE_TOKENS (a comma-separated list of isolated test-device tokens).');
}

export const options = {
    scenarios: {
        device_content_polling: {
            executor: 'per-vu-iterations',
            vus: Number(__ENV.VUS || 100),
            iterations: Number(__ENV.ITERATIONS || 60),
            maxDuration: __ENV.MAX_DURATION || '10m',
        },
    },
    thresholds: {
        http_req_failed: ['rate<0.01'],
        http_req_duration: ['p(95)<1000', 'p(99)<2000'],
    },
};

export default function () {
    const token = deviceTokens[(__VU - 1) % deviceTokens.length];
    const response = http.get(`${baseUrl}/api/device/content`, {
        headers: { Authorization: `Bearer ${token}` },
        tags: { endpoint: 'device-content' },
    });

    check(response, {
        'content request succeeded': (result) => result.status === 200,
        'content response is valid JSON': (result) => result.json('success') === true,
    });
}
