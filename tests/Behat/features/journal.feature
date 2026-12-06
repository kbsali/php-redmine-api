@journal
Feature: Interacting with the REST API for journals
    In order to interact with REST API for journals
    As a user
    I want to make sure the Redmine server replies with the correct response

    Background:
        Given I have a "NativeCurlClient" client
        And I have an issue status with the name "New"
        And I have an issue priority with the name "Normal"
        And I have a tracker with the name "Defect" and default status id "1"
        And I create a project with name "Test Project" and identifier "test-project"
        And I create an issue with the following data
            | property          | value                |
            | subject           | issue subject        |
            | project           | Test Project         |
            | tracker           | Defect               |
            | priority          | Normal               |
            | status            | New                  |
        And I update the issue with id "1" and the following data
            | property          | value                |
            | notes             | first notes          |

    Scenario: Updating the notes of a journal
        When I update the journal with the id "1" with the following data
            | property          | value                |
            | notes             | changed notes        |
        Then the response has the status code "204"
        And the response has an empty content type
        And the response has the content ""
        And the returned data is true
        When I show the issue with id "1" including journals
        Then the response has the status code "200"
        And the returned data "issue.journals" property contains "1" items
        And the returned data "issue.journals.0" property contains the following data
            | property          | value                |
            | id                | 1                    |
            | notes             | changed notes        |
            | private_notes     | false                |

    Scenario: Making the notes of a journal private
        When I update the journal with the id "1" with the following data
            | property          | value                |
            | private_notes     | true                 |
        Then the response has the status code "204"
        And the returned data is true
        When I show the issue with id "1" including journals
        Then the returned data "issue.journals.0" property contains the following data
            | property          | value                |
            | notes             | first notes          |
            | private_notes     | true                 |

    Scenario: Making the notes of a journal public again
        Given I update the journal with the id "1" with the following data
            | property          | value                |
            | private_notes     | true                 |
        When I update the journal with the id "1" with the following data
            | property          | value                |
            | notes             | public notes         |
            | private_notes     | false                |
        Then the response has the status code "204"
        And the returned data is true
        When I show the issue with id "1" including journals
        Then the returned data "issue.journals.0" property contains the following data
            | property          | value                |
            | notes             | public notes         |
            | private_notes     | false                |

    Scenario: Emptying the notes of a journal without changes deletes the journal
        When I update the journal with the id "1" with the following data
            | property          | value                |
            | notes             | {clear}              |
        Then the response has the status code "204"
        And the returned data is true
        When I show the issue with id "1" including journals
        Then the returned data "issue.journals" property is an array
        And the returned data "issue.journals" property contains "0" items

    @error
    Scenario: Try to update a non-existing journal
        When I update the journal with the id "10" with the following data
            | property          | value                |
            | notes             | changed notes        |
        Then an UnexpectedResponseException was thrown
        And the response has the status code "404"
