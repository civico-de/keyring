# Development

From the Keyring checkout, run the headless tests on two CiviCRM versions with
Docker and the published CiviKitchen CLI image:

```bash
docker run --rm --init \
  -v /var/run/docker.sock:/var/run/docker.sock -v "$PWD:$PWD" -w "$PWD" \
  -e HOME=/tmp -e CK_USER="$(id -u):$(id -g)" \
  ghcr.io/civico-de/civikitchen-cli:v1 ab standalone-6.17 standalone \
  --mount "$PWD:/var/www/html/ext/keyring:ro" -- \
  sh -ec 'cd /var/www/html/ext/keyring && CIVICRM_UF=UnitTests phpunit --log-junit /tmp/ck-ab.xml'
```

`ck ab` starts two temporary stacks, compares the JUnit results and removes the
stacks. Check the failures on **both** sides: the comparison can exit successfully
when the same test fails on both versions. The reports stay in `ck-ab-standalone-6-17-vs-standalone/`.

To inspect both sites in a browser, add `--expose --keep` before the command
separator (`--`). The CLI prints both local URLs. To remove the test stacks, run
`docker compose -f A.compose.json down -v` and `docker compose -f B.compose.json down -v` from the report directory.

For the regular checks on one version, use Keyring’s CI Compose file:

```bash
docker compose -f .docker/docker-compose.ci.yml up -d --wait
docker compose -f .docker/docker-compose.ci.yml exec -u www-data -w /var/www/html/ext/keyring app \
  ck ci --extra-phpunit-config phpunit-unit.xml.dist
docker compose -f .docker/docker-compose.ci.yml down -v
```

CI also runs lifecycle checks, template drift checks and the [end-to-end suite](../tests/e2e/measure/run.sh).
