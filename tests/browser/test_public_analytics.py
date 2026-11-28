"""Exercise built analytics JS with intercepted Google requests; never contact Google."""
import os
import unittest
from playwright.sync_api import sync_playwright, expect

BASE_URL = os.environ.get("E2E_BASE_URL")


@unittest.skipUnless(BASE_URL, "Requires disposable browser stack")
class AnalyticsConsentBrowserTest(unittest.TestCase):
    def setUp(self):
        self.playwright = sync_playwright().start()
        self.browser = getattr(self.playwright, os.environ.get("E2E_BROWSER", "chromium")).launch()
        self.context = self.browser.new_context(base_url=BASE_URL)
        self.page = self.context.new_page()

    def tearDown(self):
        self.context.close()
        self.browser.close()
        self.playwright.stop()

    def test_default_disabled_and_opt_in_lifecycle(self):
        page = self.page
        requests = []
        self.context.route("https://www.googletagmanager.com/**",
                           lambda route: (requests.append(route.request.url),
                                          route.fulfill(status=200, content_type="application/javascript", body="/* intercepted */")))
        page.goto("/search?q=private%40example.org")
        expect(page.locator("#analytics-consent")).to_have_count(0)
        self.assertEqual(requests, [])
        # Exercise the real compiled JS on a synthetic consent-enabled document.
        # Server-side HTTPS/environment/route gates are tested separately in PHP.
        asset = page.locator('script[type="module"][src]').first.get_attribute("src")
        fixture = """<!doctype html><html><head></head><body>
        <div id="analytics-consent" data-measurement-id="G-TEST1234" data-page-location="https://example.test/search">
        <button data-analytics-preferences hidden>Cookie preferences</button>
        <section id="analytics-options" hidden><button data-analytics-reject>Reject analytics</button>
        <button data-analytics-accept>Accept analytics</button></section></div>
        <script type="module" src="%s"></script></body></html>""" % asset
        self.context.route("**/analytics-ci-fixture*", lambda route: route.fulfill(
            status=200, content_type="text/html", body=fixture))
        page.goto("/analytics-ci-fixture?q=private%40example.org")
        expect(page.get_by_role("button", name="Reject analytics")).to_be_visible()
        self.assertEqual(requests, [])
        page.get_by_role("button", name="Reject analytics").click()
        page.reload()
        expect(page.get_by_role("button", name="Cookie preferences")).to_be_visible()
        expect(page.get_by_role("button", name="Accept analytics")).to_be_hidden()
        self.assertEqual(requests, [])
        page.get_by_role("button", name="Cookie preferences").click()
        with page.expect_request("https://www.googletagmanager.com/**"):
            page.get_by_role("button", name="Accept analytics").click()
        expect(page.locator('script[src*="googletagmanager.com"]')).to_have_count(1)
        events = page.evaluate("window.dataLayer.map(x => Array.from(x))")
        views = [x for x in events if x[:2] == ["event", "page_view"]]
        self.assertEqual(len(views), 1)
        self.assertEqual(views[0][2]["page_location"], "https://example.test/search")
        self.assertEqual(views[0][2]["page_referrer"], "")
        self.assertNotIn("private", str(events))
        other = self.context.new_page()
        other.goto("/analytics-ci-fixture")
        expect(other.locator('script[src*="googletagmanager.com"]')).to_have_count(1)
        other.get_by_role("button", name="Cookie preferences").click()
        other.get_by_role("button", name="Reject analytics").click()
        expect(other.locator('script[src*="googletagmanager.com"]')).to_have_count(0)
        other.close()
        page.wait_for_load_state("load")
        expect(page.get_by_role("button", name="Cookie preferences")).to_be_visible()
        expect(page.locator('script[src*="googletagmanager.com"]')).to_have_count(0)
        self.assertEqual(page.evaluate("localStorage.getItem('student-perks.analytics.v1.G-TEST1234')"), "rejected")
