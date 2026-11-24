<?php

$json = '{
  "candidates": [
    {
      "content": {
        "parts": [
          { "text": "Première partie." },
          { "text": "Deuxième partie." }
        ],
        "role": "model"
      },
      "finishReason": "STOP"
    }
  ],
  "usageMetadata": {
    "promptTokenCount": 18,
    "candidatesTokenCount": 12,
    "totalTokenCount": 30
  }
}';

$resultat = json_decode(
    $json,
    true,                 
    512,                  
    JSON_THROW_ON_ERROR   
);

echo $resultat['candidates'][0]['content']['parts'][1]['text'];
echo $resultat['candidates'][0]['finishReason'];
echo $resultat['usageMetadata']['totalTokenCount'];