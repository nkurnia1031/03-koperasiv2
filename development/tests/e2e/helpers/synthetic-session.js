async function sessionRequest(page, method, payload, runToken = process.env.KJPPT_SQLITE_E2E_RUN_ID) {
  const endpoint = new URL('/__sqlite-e2e/session', process.env.KJPPT_SQLITE_E2E_BASE_URL).toString();
  return page.evaluate(async ({ url, requestMethod, requestPayload, runToken }) => {
    const response = await fetch(url, {
      method: requestMethod,
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'X-KJPPT-SQLite-E2E-Token': runToken
      },
      ...(requestPayload === undefined ? {} : { body: JSON.stringify(requestPayload) })
    });
    const contentType = response.headers.get('content-type') || '';
    const body = contentType.includes('application/json') ? await response.json() : null;
    return { status: response.status, contentType, body };
  }, {
    url: endpoint,
    requestMethod: method,
    requestPayload: payload,
    runToken
  });
}

async function createSyntheticSession(page, roleCode) {
  const result = await sessionRequest(page, 'POST', { role_code: roleCode });
  if (result.status !== 200 || !result.contentType.includes('application/json')) {
    throw new Error(`Synthetic ${roleCode} session setup failed with HTTP ${result.status}.`);
  }
  return result.body;
}

async function readSyntheticSession(page) {
  const result = await sessionRequest(page, 'GET');
  if (result.status !== 200 || !result.contentType.includes('application/json')) {
    throw new Error(`Synthetic session read failed with HTTP ${result.status}.`);
  }
  return result.body;
}

module.exports = { createSyntheticSession, readSyntheticSession, sessionRequest };
