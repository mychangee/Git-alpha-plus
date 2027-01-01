# WeAuth protocol findings

## Capture context

- Date: 2027-01-01.
- Account type: WeChat official account test account or personal subscription account configured in WeChat Developer Platform message push.
- Local target: PR3 head on local Docker, exposed through a temporary HTTPS tunnel.
- Encryption mode: plaintext XML.
- Real openid values, tokens, signatures, and message ids were redacted from this document and the fixture.

## Observed server URL verification

- Method: `GET`.
- Query parameters observed: `signature`, `echostr`, `timestamp`, `nonce`.
- Observed query order: `signature`, `echostr`, `timestamp`, `nonce`.
- User agent: `Mozilla/4.0`.
- Source address observed at WordPress: `172.20.0.1`. This is the local tunnel proxy gateway, not a direct WeChat egress address. Headers `X-Forwarded-For` and `CF-Connecting-IP` were empty.
- Signature result: verified with the shared server Token using `sha1` over the string-sorted `token`, `timestamp`, and `nonce` values. Returning the raw `echostr` completed the verification.

## Observed message callback

- Method: `POST`.
- Query parameters observed: `signature`, `timestamp`, `nonce`, `openid`.
- Extra field: the POST query includes `openid`. It matched the XML `FromUserName` value. The signature still validates over `token`, `timestamp`, and `nonce` only.
- Content type: plaintext XML.
- XML fields observed in order: `ToUserName`, `FromUserName`, `CreateTime`, `MsgType`, `Content`, `MsgId`.
- `MsgType` value: `text`.
- Openid field: `FromUserName`, length 28 in the captured message.
- Content field: `Content`, carrying an 8-character uppercase alphanumeric login code.
- Message id field: `MsgId`, present on both captured callbacks.
- User agent: `Mozilla/4.0`.
- Source address observed at WordPress: local tunnel proxy gateway `172.20.0.1`.
- Signature result: verified for both captured callbacks.
- Two callbacks from the same WeChat account reused the same created WordPress user and `wx_openid`, with no duplicate account.

## Replay and tamper behavior

- Invalid signature: rejected with HTTP 403 before XML parsing or user lookup.
- Stale timestamp: rejected with HTTP 403 when the timestamp skew exceeds 300 seconds.
- Malformed XML: rejected without user or session changes.
- Duplicate `MsgId`: rejected by the replay cache without a second user or session transition.
- Duplicate signed query: rejected by the signed-request replay cache.
- Query `openid` mismatch with XML `FromUserName`: rejected when the extra query field is present and differs.
- Message events do not include nickname or avatar. The account uses a generated display name, default avatar, and the email binding flow for contact information.

## Implementation decision

The WeChat official-account message-code flow is implemented in `include/server.php` and `functions.php` without any third-party relay. Login uses a static official-account QR image, a one-time 8-character code, a 32-hex HttpOnly browser ticket, WeChat signature verification, timestamp skew checks, signed-request and `MsgId` replay caches, and one-time session consumption.
