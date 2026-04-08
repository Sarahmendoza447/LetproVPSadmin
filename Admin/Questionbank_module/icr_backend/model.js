/*
  This code sample shows Custom Model operations with the Azure AI Document Intelligence client library. 

  To learn more, please visit the documentation - Quickstart: Document Intelligence (formerly Form Recognizer) SDKs
  https://learn.microsoft.com/azure/ai-services/document-intelligence/quickstarts/get-started-sdks-rest-api?pivots=programming-language-javascript
*/

const DocumentIntelligence = require("@azure-rest/ai-document-intelligence").default,
{ getLongRunningPoller, isUnexpected } = require("@azure-rest/ai-document-intelligence");
const { execSync } = require('child_process');

/*
* This sample shows how to analyze a document using a model with a given ID. The model ID may refer to any model,
* whether custom, prebuilt, composed, etc.
*
* @summary analyze a document using a model by ID
*/
async function main() {
    // Get Azure configuration from database via PHP
    let azureConfig;
    try {
        const phpPath = require('path').resolve(__dirname, 'get_azure_config.php');
        const configJson = execSync(`php "${phpPath}"`, { encoding: 'utf-8' });
        azureConfig = JSON.parse(configJson);
        
        if (azureConfig.error) {
            console.error("Azure configuration error:", azureConfig.error);
            process.exit(1);
        }
    } catch (err) {
        console.error("Failed to retrieve Azure configuration from database:", err);
        process.exit(1);
    }

    const key = azureConfig.key;
    const endpoint = azureConfig.endpoint;
    const modelId = azureConfig.modelId;
    const filePath = process.argv[2];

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