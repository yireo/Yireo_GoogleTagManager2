# Browser/outbox correlation

The regular Luma and Hyvä server-side specs do not require direct database access. The additional correlation case runs on the Hersir host, where it can query the module environment through a read-only PHP CLI helper. No Magento route is installed, and the sender is not called. The case uses synthetic Analytics cookies and a reserved `.invalid` destination.

After preparing the module's normal test environment, run from the module checkout. Set `TEST_URL` to the prepared Magento hostname with the module's published nginx HTTPS port, `TEST_TOKEN` to the environment's test token, `GTM_TEST_HERSIR` to the absolute path of the Hersir executable, and `PLAYWRIGHT_RUNNER` to the functional-test distribution's `Test/Playwright` directory with its dependencies and Chromium installed. Use the environment's trusted CA for HTTPS. Before configuring the store or placing an order, the spec checks that the hostname matches the Magento configuration, resolves to loopback, and uses the module's actual published port.

If Magento generates absolute static asset URLs on its canonical origin, the browser test fetches those assets through the verified port. This does not change the store's configured URLs or expose an extra listener.

```bash
NODE_PATH="$PLAYWRIGHT_RUNNER/node_modules" \
  "$PLAYWRIGHT_RUNNER/node_modules/.bin/playwright" test \
  --config Test/Playwright/serverside-outbox.config.ts
```

Use the host runner directly rather than invoking `hersir playwright` for this config: the host runner must be able to invoke `hersir docker-compose` during the test without waiting for a Playwright command that already holds the environment lock.
