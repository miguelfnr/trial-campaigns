# Campaign Manager — Technical Trial

# CHANGES

## Contact Lists
- Fixed delete logic: cannot delete list if associated campaigns exist.
- Frontend displays error message: "Cannot delete list with campaigns".
- Enabled updating list names via inline input.
- Multi-select for adding multiple contacts to a list implemented.
- Pagination preserved when adding/updating/deleting contacts.

## Contacts
- Added unsubscribe endpoint: `/api/contacts/{id}/unsubscribe`.
- Multi-select assignment to contact lists enabled.

## Campaigns
- Campaign creation, update, dispatch, and view implemented.
- Status workflow:
    - `draft` → newly created
    - `sending` → emails being processed
    - `completed` → all emails sent
    - `failed` → individual send failures tracked
- Dispatch uses queued job `SendCampaignEmail`.
- Stats (`pending`, `sent`, `failed`) aggregated via database queries.
- Frontend shows buttons conditionally depending on status:
    - `Dispatch` shows only if campaign has pending emails.
    - `View` shows details.
    - `Update` and `Delete` functional.
- Fixed ENUM for `status` in campaigns table to prevent SQL truncation errors.
- Kernel schedules campaign dispatch check every minute.
- Frontend updates in real-time to reflect current status.

## General
- FormRequest classes used for validation on API endpoints.
- Proper handling of foreign key constraints.
- Pagination added to all list endpoints.
- Logs added for failed email sends with error messages.


## Testing
- Added a Feature Test: CampaignFeatureTest
- The test validates:
    - Campaign creation
    - Dispatch execution
    - Creation of campaign_sends records
  

- Note:
  - Initially, I was not familiar with writing Laravel Feature Tests.
  - I researched the topic and implemented a working test that successfully validates the campaign dispatch flow.


- Environment adjustments:
  - Using Laragon as the development server.
  - Using HeidiSQL to manage the MySQL database.
  - Avoided using SQLite for testing because Laravel Feature Tests with in-memory SQLite caused driver issues and foreign key errors.
  - Configured .env.testing to connect to the local MySQL database instead.
