@project_file
Feature: Interacting with the REST API for project files
    In order to interact with REST API for project files
    As a user
    I want to make sure the Redmine server replies with the correct response

    Scenario: Listing of zero files
        Given I have a "NativeCurlClient" client
        And I create a project with name "Test Project" and identifier "test-project"
        When I list the files of the project with the identifier "test-project"
        Then the response has the status code "200"
        And the response has the content type "application/json"
        And the returned data has only the following properties
            """
            files
            """
        And the returned data contains the following data
            | property          | value                |
            | files             | []                   |

    Scenario: Adding a file to a project
        Given I have a "NativeCurlClient" client
        And I create a project with name "Test Project" and identifier "test-project"
        And I upload the content of the file "%tests_dir%/Fixtures/testfile_01.txt" with the following data
            | property          | value                |
            | filename          | testfile.txt         |
        When I add a file to the project with the identifier "test-project" with the following data
            | property          | value                                                              |
            | token             | 1.7b962f8af22e26802b87abfa0b07b21dbd03b984ec8d6888dabd3f69cff162f8 |
            | filename          | project-file.txt                                                   |
            | description       | The file of the project                                            |
        Then the response has the status code "204"
        And the response has an empty content type
        And the response has the content ""
        And the returned data is true

    Scenario: Listing of a file of a project
        Given I have a "NativeCurlClient" client
        And I create a project with name "Test Project" and identifier "test-project"
        And I upload the content of the file "%tests_dir%/Fixtures/testfile_01.txt" with the following data
            | property          | value                |
            | filename          | testfile.txt         |
        And I add a file to the project with the identifier "test-project" with the following data
            | property          | value                                                              |
            | token             | 1.7b962f8af22e26802b87abfa0b07b21dbd03b984ec8d6888dabd3f69cff162f8 |
            | filename          | project-file.txt                                                   |
            | description       | The file of the project                                            |
        When I list the files of the project with the identifier "test-project"
        Then the response has the status code "200"
        And the response has the content type "application/json"
        And the returned data has only the following properties
            """
            files
            """
        And the returned data "files" property is an array
        And the returned data "files" property contains "1" items
        And the returned data "files.0" property is an array
        And the returned data "files.0" property contains the following data
            | property          | value                                                              |
            | id                | 1                                                                  |
            | filename          | project-file.txt                                                   |
            | filesize          | 65                                                                 |
            | content_type      | text/plain                                                         |
            | description       | The file of the project                                            |
            | content_url       | %redmine_base_url%/attachments/download/1/project-file.txt         |
            | downloads         | 0                                                                  |

    Scenario: Adding a file to a version of a project
        Given I have a "NativeCurlClient" client
        And I create a project with name "Test Project" and identifier "test-project"
        And I create a version with name "Test-Version" and project identifier "test-project"
        And I upload the content of the file "%tests_dir%/Fixtures/testfile_01.txt" with the following data
            | property          | value                |
            | filename          | testfile.txt         |
        And I add a file to the project with the identifier "test-project" with the following data
            | property          | value                                                              |
            | token             | 1.7b962f8af22e26802b87abfa0b07b21dbd03b984ec8d6888dabd3f69cff162f8 |
            | version_id        | 1                                                                  |
        When I list the files of the project with the identifier "test-project"
        Then the response has the status code "200"
        And the returned data "files" property contains "1" items
        And the returned data "files.0.version" property is an array
        And the returned data "files.0.version" property contains the following data
            | property          | value                |
            | id                | 1                    |
            | name              | Test-Version         |

    @error
    Scenario: Try to list the files of a non-existing project
        Given I have a "NativeCurlClient" client
        When I list the files of the project with the identifier "not-existing"
        Then an UnexpectedResponseException was thrown
        And the response has the status code "404"

    @error
    Scenario: Try to add a file with a token that does not exist
        Given I have a "NativeCurlClient" client
        And I create a project with name "Test Project" and identifier "test-project"
        When I add a file to the project with the identifier "test-project" with the following data
            | property          | value                |
            | token             | 1.doesnotexist       |
        Then an UnexpectedResponseException was thrown
        And the response has the status code "404"

    @error
    Scenario: Try to add a file to a non-existing project
        Given I have a "NativeCurlClient" client
        And I upload the content of the file "%tests_dir%/Fixtures/testfile_01.txt" with the following data
            | property          | value                |
            | filename          | testfile.txt         |
        When I add a file to the project with the identifier "not-existing" with the following data
            | property          | value                                                              |
            | token             | 1.7b962f8af22e26802b87abfa0b07b21dbd03b984ec8d6888dabd3f69cff162f8 |
        Then an UnexpectedResponseException was thrown
        And the response has the status code "404"
