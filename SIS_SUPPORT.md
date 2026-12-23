# mySaylor Support for Learn and Degrees

Version 8.8.0 enables public Knowledge lookup once on the exact HTTPS Learn and Degrees site roots when there is no saved choice. All other sites start with the reader off. Existing choices are preserved. SIS ticket handoff remains off by default. Each Moodle site has independent controls under **Advanced → Integrations and governance → FAQ & Support**. See the [SIS operator guide](https://github.com/saylordotorg/sis/blob/main/docs/support-sola.md) in the paired SIS checkout.

## Use published mySaylor help articles

This setting can coexist with Zendesk. SOLA fetches a public index from `https://api.my.saylor.org/help/articles` and matches support questions locally against the first 60 titles and URL names per language. It checks the current public article again before including one short excerpt and a citation in the model prompt. No learner ID, chat text or student token goes to the catalog. An approved, current public release is required. If the article is missing, changed, withdrawn or unavailable, SOLA can continue with its existing FAQ. A two-minute index cache may delay new entries.

## Offer mySaylor Course Support requests

The Zendesk switch has priority. Keep the mySaylor ticket option off while Zendesk owns escalation. A Zendesk failure never triggers a mySaylor send. Before a separately authorized cutover, coordinate the following with the SIS operator.

1. Confirm the SIS receiver, Moodle identity source, active Degrees sign-in mapping, explicit portal setting and staffed Course Support intake are ready. Learn requires a registered Learn identity and a linked Degrees account. Email or certificate matching is insufficient.
2. Match the protected **mySaylor site signing key** to the receiver on each enabled site. Use independent random values of at least 32 characters. Do not reuse another credential. The server derives the site from the exact HTTPS Moodle root on Learn or Degrees. It only submits to `https://api.my.saylor.org/support/sola/escalate`.
3. An unresolved course question in ordinary text chat can prompt **Review this question for mySaylor Course Support**. The learner has 30 minutes from the original question to review their own message, account details and course. They must check the consent box and choose **Send this question to Course Support**. The link is temporary and excluded from the saved conversation.
4. The server submits the selected question, Moodle site, user ID, email, course when shown, consent and a stable reference. It excludes images, attachments and other messages. An uncertain result directs the learner to **My requests**. Repeating the same review uses the same reference. A confirmed ticket follows the SIS record policy independently of chat deletion.

Keep sensitive disclosures, exam issues, complaints, appeals and account access on their existing routes. Keyword safeguards target common English phrases and cannot recognize every disclosure. Test language coverage before release. Stop submissions by disabling the Moodle option and removing the site from the SIS allowlist. Leave existing tickets available for follow-up.

## Verify in isolation

Run the following from an isolated Moodle PHPUnit checkout with this plugin installed, with real mail and external network access blocked. Use the site's usual plugin release process and refresh Moodle caches. Never imitate an allowed production host against a live API.

```sh
vendor/bin/phpunit local/ai_course_assistant/tests/sis_knowledge_test.php
vendor/bin/phpunit local/ai_course_assistant/tests/sis_support_test.php
vendor/bin/phpunit local/ai_course_assistant/tests/zendesk_client_test.php
vendor/bin/phpunit local/ai_course_assistant/tests/zendesk_failure_test.php
vendor/bin/phpunit local/ai_course_assistant/tests/zendesk_consent_test.php
vendor/bin/phpunit local/ai_course_assistant/tests/privacy/external_locations_test.php
vendor/bin/phpunit local/ai_course_assistant/tests/secrets_test.php
vendor/bin/phpunit local/ai_course_assistant/tests/settings_layout_test.php
```

With intercepted HTTPS and a synthetic learner, test a broken unit link, cancellation, a wrong user, expiry, an edited turn and a repeated confirmation. Check that a disabled site, missing linked identity or closed intake yields no new case. The chat itself must never POST a ticket. The learner must see the review page first.
