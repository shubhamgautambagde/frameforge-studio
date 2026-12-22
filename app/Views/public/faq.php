<h1>Frequently asked questions</h1>
<div class="faq mt-4">
  <details><summary>What do I need to render AI video?</summary><p>A configured external video provider. The application safely handles projects, queues, credits and reviews; when no provider key is connected, render jobs fail honestly with a <code>provider_disabled</code> reason and reserved credits are released.</p></details>
  <details><summary>How do render credits work?</summary><p>Credits are reserved when a render job is requested. A successful render keeps the reservation; failure or cancellation releases it. Monthly grants follow the active plan.</p></details>
  <details><summary>Can I upload my own clips?</summary><p>Yes. Uploaded images and video files stay in private storage, pass MIME and size validation, and enter the review queue like provider clips.</p></details>
  <details><summary>Which exports are supported today?</summary><p>SRT caption files, JSON project manifests and ZIP archives containing the manifest plus captions. MP4 video output requires the connected render provider.</p></details>
  <details><summary>Who can see my work?</summary><p>Only members of your workspace. Role permissions control creation, editing, review and downloads; every record is checked against the workspace server-side.</p></details>
  <details><summary>Is this suitable for shared hosting?</summary><p>Yes: plain PHP and MySQL with no Node build chain. Cron-dependent retry workers are optional and degrade gracefully when the host blocks CLI jobs.</p></details>
</div>
