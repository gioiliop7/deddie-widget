# DEDDIE Outages Widget for WordPress

**Display scheduled power outages** directly from the DEDDIE system.

---

## Features

- Minimal and responsive design.  
- Can display outages for **any Prefecture and Municipality** in Greece.  
- Fetches data directly from [siteapps.deddie.gr](https://siteapps.deddie.gr).  
- No external libraries or CSS/JS required.  
- Custom box with **Powered by DEDDIE** and official logo.  

---

## Installation

1. Download or clone the repo into `wp-content/plugins/`.  
2. Activate the plugin from WordPress Admin > Plugins.  
3. Add the shortcode to any page:

```text
[deddie_outages prefecture="10" municipalities="municipalityid1,municipalityid2..."]
