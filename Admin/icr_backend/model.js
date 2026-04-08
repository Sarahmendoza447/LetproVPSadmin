
const DocumentIntelligence = require("@azure-rest/ai-document-intelligence").default,
{ getLongRunningPoller, isUnexpected } = require("@azure-rest/ai-document-intelligence");


async function main() {

    const key = process.env.AZURE_FORM_RECOGNIZER_KEY || "YOUR_AZURE_KEY_HERE";
    const endpoint = process.env.AZURE_ENDPOINT || "https://icrletpro.cognitiveservices.azure.com/";
    const modelId = "trial5";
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

    console.log(JSON.stringify(pollResult.body, null, 2));
}

main().catch((error) => {
  console.error("An error occurred:", error);
  process.exit(1);
});