/*
  This code sample shows Custom Model operations with the Azure AI Document Intelligence client library. 

  To learn more, please visit the documentation - Quickstart: Document Intelligence (formerly Form Recognizer) SDKs
  https://learn.microsoft.com/azure/ai-services/document-intelligence/quickstarts/get-started-sdks-rest-api?pivots=programming-language-javascript
*/

const DocumentIntelligence = require("@azure-rest/ai-document-intelligence").default,
{ getLongRunningPoller, isUnexpected } = require("@azure-rest/ai-document-intelligence");

/*
* This sample shows how to analyze a document using a model with a given ID. The model ID may refer to any model,
* whether custom, prebuilt, composed, etc.
*
* @summary analyze a document using a model by ID
*/
async function main() {
  /*
    Remember to remove the key from your code when you're done, and never post it publicly. For production, use
    secure methods to store and access your credentials. For more information, see 
    https://docs.microsoft.com/en-us/azure/cognitive-services/cognitive-services-security?tabs=command-line%2Ccsharp#environment-variables-and-application-configuration
  */
    // Accept parameters from command line: node model.js <filePath> <azureKey> <azureEndpoint> <modelId>
    const filePath = process.argv[2];
    const key = process.argv[3];
    const endpoint = process.argv[4];
    const modelId = process.argv[5] || "trial9"; // Default to trial9 if not provided
    
    // Validate required parameters
    if (!filePath || !key || !endpoint) {
        console.error("Missing required parameters. Usage: node model.js <filePath> <azureKey> <azureEndpoint> [modelId]");
        process.exit(1);
    }

    const fs = require("fs");
    let fileData;
    try {
        fileData = fs.readFileSync(filePath);
    } catch (err) {
        console.error("Failed to read file:", err);
        process.exit(1);
    }

    const client = DocumentIntelligence(endpoint, {key:key});
    const initialResponse = await client
        .path("/documentModels/{modelId}:analyze", modelId)
        .post({
            contentType: "application/pdf",
            body: fileData
        });

    if (isUnexpected(initialResponse)) {
        console.error("Azure API error:", initialResponse.body.error);
        process.exit(1);
    }

    const poller = getLongRunningPoller(client, initialResponse);
    const pollResult = await poller.pollUntilDone();
    // Output the full raw JSON response for debugging
    console.log(JSON.stringify(pollResult.body, null, 2));
}

main().catch((error) => {
  console.error("An error occurred:", error);
  process.exit(1);
});