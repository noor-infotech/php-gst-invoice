# Security Policy

## Reporting a vulnerability

If you find a security issue in php-gst-invoice, please report it
privately instead of opening a public issue.

Email: **info@noorinfotech.co.in** with the subject
"Security: php-gst-invoice".

Please include:

- What the issue is and where it is (file and line, if you know it).
- A small reproduction, if you have one.
- What you think the impact is.

We will acknowledge your report, investigate, and fix it before
disclosing anything publicly.

## Scope

This library performs calculations on data the caller supplies. It
does not store data, make network requests, or talk to any government
portal. A security report should therefore be about the code in this
repository — for example, an input that crashes the library or
produces a wrong result that could mislead an invoice.

## What this library does not protect

This library cannot verify that a GSTIN is registered, that an
invoice number is consecutive for a financial year, or that a rate
you pass in is the correct rate for your goods or services. Those
checks belong to your invoicing system and to the GST portal.
