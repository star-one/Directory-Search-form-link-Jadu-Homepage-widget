# Directory Search form link Jadu Homepage widget
Enables a content editor to allow a user to search for a record in a Jadu Directory, which can then be passed to a Jadu form.

When building a form you might want to include input from a set of options which are included in a Jadu Directory - for example, a list of schools, or a list of parks or libraries, or whatever.

Ideally, there would be a core Jadu form component to do this, but in the absence of one, here is a Homepage widget which you can use before a form proper to provide that search, which creates a link to the form of choice with the selected value in the querystring - which you can then pick up using a Prefill on the form.

As developed here it allows you to daisy chain one search widget to another search widget, because the use case it was developed for required the ability for the user to select two options rather than one option, with the additional ability to skip either search or result. You can see that in use on https://www.birmingham.gov.uk/homepage/501/senar_phase_transfer_preferences_for_pupils_with_an_ehcp_-_first_school_preference

There is no denying there is a certain jankiness to this widget - feel free to improve it if you like!
