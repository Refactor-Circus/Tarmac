import createClient from 'openapi-fetch';
/** Whether a parse, an extraction or an analysis has settled and polling can stop. */
export function isSettled(status) {
    return status === 'completed' || status === 'failed';
}
/**
 * Create a client for Tarmac's JSON API.
 *
 * `baseUrl` is the host's `tarmac.routes.prefix` URL, for example
 * `https://app.test/api/tarmac`: the client assumes no prefix.
 */
export function createTarmacClient(options) {
    return createClient(options);
}
