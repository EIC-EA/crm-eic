# VM_Fundraising_Assessment_Eu_Survey_Mapping is a helper for eic_import extension.
It renames the item's header the following way
- "Organisation PIC number" -> "PIC"
- "Company Name:" -> "Company Name"
- "Founder's Primary Contact Email:" => "Founder's Primary Contact Email"
- "Founders primary contact phone number:" -> "Founders primary contact phone number"
- "EIC project number (under most recent EIC programme, if funded under several)" -> "Project Number"
- "EIC project acronym (under most recent EIC programme, if funded under several)" -> "Project acronym"

# VM_Fundraising_Assessment_Eu_Survey is a helper for eic_importer extension.
It performs the following for each item's attributes

### "Project Number"
Find the newest activity of type "EIC_Awardee_Project" where EIC_Horizon_Europe_Project_information.Project_Number field = "Project Number" field.

If no project is found, create a project:
- contact : the organisation
- EIC_Horizon_Europe_Project_information.Project_Number : "Project Number" field value 
- EIC_Horizon_Europe_Project_information.Project_Title : "Project Acronym" field value

### "PIC"
Used to match an existing organisation using Organisation identifiers/PIC custom field. If there is no matching organisation, a new one organisation of subtype "EIC Organisation" will be created.

If an organisation is created use the following field:
- EIC_Organisation_identifiers.PIC : "PIC" field

Find the most recently created case of type "eic_sr_venturematch" where the organisation is the Client and whose status is not closed.

If a case is found & Status = "Requested" or "Waiting EU Survey answer"
Change the status to "Calibration"

If there is not such a case, create it and set the the organisation and the client:
- case client: the organisation
- case type: "eic_sr_venturematch"
- case status: "Calibration"
- case subject : "Service Request - EIC VentureMatch"
- EIC_Awardee_information.EIC_Title: "Service Request - EIC VentureMatch"
- EIC_Awardee_information.Organisation_PIC_number : "PIC" field

Update the case with the project fields:
- EIC_Awardee_information.EIC_Project_ID : "Project Number" field
- EIC_Awardee_information.EIC_Project_Activity : the previously found or created project
- EIC_Awardee_information.EIC_Project_Acronym
- EIC_Awardee_information.Project_Funding
- EIC_Awardee_information.Project_Category
- EIC_Awardee_information.Project_Funding_Type
- EIC_Awardee_information.Project_Cut_Off_Date

### "Company Name"
It will be the name of organisation if it is created. It is unused if the organisation already exists.

### "Founder's Primary Contact Email"
Use the contact email to find the contact. Create the contact if no match. With the contact matched or created, link the contact to the company using the Relationship "Founder is". The relationship should also be linked to the case that was previously found or created.

### "Founders primary contact phone number"
Phone number of the contact that was found or created based on the email

### "Company Website URL"
Company website of type "Main". If the url does not start with https://, prepend it.

### "Company LinkedIn Profile URL"
Found or create organisation website of type "Social"

### Primary Sector/Industry Cluster
Organisation.EIC_Fundraising_Assessment.Primary_Sector_Cluster 

### Current Fundraising Round (e.g., Pre-Seed, Seed, Series A)
Organisation.EIC_Fundraising_Assessment.Current_Fundraising_Round

### Amount Currently Raising (in currency, e.g., €500k) or Next Raise Planned Amount
Organisation.EIC_Fundraising_Assessment.Amount_Currently_Raising

### Current Runway (in months)
Organisation.EIC_Fundraising_AssessmentCurrent_Runway_Months

### Have you raised capital before?
Organisation.EIC_Fundraising_AssessmentRaised_Capital_Before

### List Current Key Investors (VCs, Angels, Corporate VCs, etc.) SEPARATE with "," please.
Organisation.EIC_Fundraising_AssessmentCurrent_Key_Investors

### Total Amount Raised to Date (in currency)
Organisation.EIC_Fundraising_AssessmentTotal_Amount_Raised

### Target Close Date for Current Round
Organisation.EIC_Fundraising_AssessmentTarget_Close_Date

### Intended Use of Funds for the Current Raise (Brief Summary)
Organisation.EIC_Fundraising_AssessmentIntended_Use_Of_Funds

### Pitchdeck Upload (PDF only) If you have no Docsend/Sharing Link
Organisation.EIC_Fundraising_AssessmentDo not import

### Link to Pitchdeck (Please make sure it is accessible)
Organisation.EIC_Fundraising_AssessmentLink_Pitchdeck

### Existing Materials: Financial Model Link
Organisation.EIC_Fundraising_AssessmentLink_Financial_Model

### Existing Materials: Data Room Link (if applicable)
Organisation.EIC_Fundraising_AssessmentLink_Data_Room

### Date - Filled out (today)
Do not import

### Multiple Choice Question
Organisation.EIC_Fundraising_AssessmentPriorities

### Confirmation that all provided links (Pitch Deck, Financial Model, Data Room) are accessible and do not require further access requests.
Do not import

### Dealroom Profile Link or Dealroom Company ID (if available)
Organisation.EIC_Fundraising_Assessment.Dealroom_Profile

### Country of Incorporation/Primary Operation
Organisation.EIC_Fundraising_Assessment.Country_Of_Incorporation

### How did you learn about Venture Match?
If "Other - please specify:" is empty
case.eic_sr_venturematch_data.How_did_you_learn_about_Venture_Match_

### Other - please specify:
case.eic_sr_venturematch_data.How_did_you_learn_about_Venture_Match_

### Creation date
Case open date