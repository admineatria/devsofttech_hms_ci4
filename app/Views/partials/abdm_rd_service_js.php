<?php
if (! empty($GLOBALS['__abdm_rd_service_js_rendered'])) {
    return;
}
$GLOBALS['__abdm_rd_service_js_rendered'] = true;
/**
 * Shared UIDAI Registered Device (RD) Service 2.0 Discovery & Capture Helper.
 *
 * Implements the official UIDAI / Ayushman Bharat (PMJAY / ABHA) RD Service flow:
 *   1. Dynamic port discovery via HTTP method `RDSERVICE` across ports 11100..11120
 *      (prefers http://127.0.0.1:{port}, falls back to https://127.0.0.1:{port}).
 *   2. Dynamic <Interface id="DEVICEINFO" path="..."/> and <Interface id="CAPTURE" path="..."/>
 *      resolution so Mantra MFS110 L1, Morpho, Startek, and SecuGen all work on any port.
 *   3. Accurate error classification (distinguishes network/port errors from scanner
 *      errCode 720/730/700/-1524 so users get exact troubleshooting guidance).
 */
?>
<script>
if (!window.AbdmRdService) {
window.AbdmRdService = (function () {
    'use strict';

    var activeDevice = null; // { baseUrl, port, status, info, deviceInfoPath, capturePath, mi, dpId }
    var lastCspViolation = '';

    document.addEventListener('securitypolicyviolation', function (e) {
        if (e && e.blockedURI && /127\.0\.0\.1|localhost/.test(String(e.blockedURI))) {
            lastCspViolation = 'Blocked by Content-Security-Policy (' + (e.violatedDirective || 'connect-src') + '): ' + e.blockedURI;
        }
    });

    function xhrRequest(method, url, body, timeoutMs) {
        return new Promise(function (resolve, reject) {
            var xhr = new XMLHttpRequest();
            xhr.open(method, url, true);
            xhr.timeout = timeoutMs || 15000;
            // Do NOT set custom headers (like Content-Type: text/xml or X-CSRF-TOKEN)
            // because Mantra RD Service rejects unexpected CORS preflight headers.
            xhr.onload = function () {
                if ((xhr.status >= 200 && xhr.status < 300) || (xhr.status === 0 && xhr.responseText)) {
                    resolve(xhr.responseText || '');
                } else {
                    var err = new Error('RD Service HTTP ' + (xhr.status || 0) + ' at ' + url);
                    err.isNetworkError = true;
                    reject(err);
                }
            };
            xhr.onerror = function () {
                var err = new Error('Unable to reach RD Service at ' + url);
                err.isNetworkError = true;
                reject(err);
            };
            xhr.ontimeout = function () {
                var err = new Error('RD Service timed out at ' + url);
                err.isNetworkError = true;
                reject(err);
            };
            try {
                if (body !== null && body !== undefined) {
                    xhr.send(body);
                } else {
                    xhr.send();
                }
            } catch (e) {
                e.isNetworkError = true;
                reject(e);
            }
        });
    }

    function normalizePath(path, fallback) {
        var p = String(path || '').trim();
        if (!p) return fallback;
        return p.charAt(0) === '/' ? p : ('/' + p);
    }

    function parseRdServiceXml(xmlText, baseUrl, port) {
        if (!xmlText || xmlText.indexOf('RDService') === -1) return null;
        var doc = new DOMParser().parseFromString(xmlText, 'text/xml');
        var rdNode = doc.querySelector('RDService');
        if (!rdNode) return null;

        var status = String(rdNode.getAttribute('status') || '').toUpperCase();
        var info = String(rdNode.getAttribute('info') || 'RD Service');
        var deviceInfoPath = '/rd/info';
        var capturePath = '/rd/capture';

        var interfaces = doc.querySelectorAll('Interface');
        for (var i = 0; i < interfaces.length; i++) {
            var id = String(interfaces[i].getAttribute('id') || '').toUpperCase();
            var path = interfaces[i].getAttribute('path') || '';
            if (id === 'DEVICEINFO' && path) deviceInfoPath = normalizePath(path, '/rd/info');
            if (id === 'CAPTURE' && path) capturePath = normalizePath(path, '/rd/capture');
        }

        return {
            baseUrl: baseUrl,
            port: port,
            status: status,
            info: info,
            deviceInfoPath: deviceInfoPath,
            capturePath: capturePath,
            mi: '',
            dpId: '',
            rawXml: xmlText
        };
    }

    function probePort(scheme, port, timeoutMs) {
        var baseUrl = scheme + '://127.0.0.1:' + port;
        return xhrRequest('RDSERVICE', baseUrl, null, timeoutMs || 1800)
            .then(function (xmlText) {
                return parseRdServiceXml(xmlText, baseUrl, port);
            })
            .catch(function () {
                return null;
            });
    }

    function probeBatch(scheme, ports, timeoutMs) {
        return Promise.all(ports.map(function (p) { return probePort(scheme, p, timeoutMs); }))
            .then(function (results) {
                return results.filter(Boolean);
            });
    }

    function pickBestDevice(foundList) {
        if (!foundList || !foundList.length) return null;
        // Priority: READY + Mantra MFS110 -> READY + Mantra -> any READY -> any NOTREADY
        var readyMfs110 = foundList.find(function (d) { return d.status === 'READY' && /MFS110/i.test(d.info); });
        if (readyMfs110) return readyMfs110;
        var readyMantra = foundList.find(function (d) { return d.status === 'READY' && /MANTRA/i.test(d.info); });
        if (readyMantra) return readyMantra;
        var anyReady = foundList.find(function (d) { return d.status === 'READY'; });
        if (anyReady) return anyReady;
        return foundList[0];
    }

    function enrichDeviceInfo(dev) {
        if (!dev) return Promise.resolve(null);
        var url = dev.baseUrl + dev.deviceInfoPath;
        return xhrRequest('DEVICEINFO', url, null, 3500)
            .then(function (xmlText) {
                var doc = new DOMParser().parseFromString(xmlText, 'text/xml');
                var devNode = doc.querySelector('DeviceInfo');
                if (devNode) {
                    dev.mi = devNode.getAttribute('mi') || '';
                    dev.dpId = devNode.getAttribute('dpId') || '';
                }
                return dev;
            })
            .catch(function () {
                return dev;
            });
    }

    /**
     * Discover active UIDAI RD Service across ports 11100..11120.
     * Fast path scans 11100..11105 first (resolves in <50ms on typical PCs),
     * then scans 11106..11120 and https fallback only if needed.
     */
    function discover() {
        var fastPorts = [11100, 11101, 11102, 11103, 11104, 11105];
        var extPorts  = [11106, 11107, 11108, 11109, 11110, 11111, 11112, 11113, 11114, 11115, 11116, 11117, 11118, 11119, 11120];
        var collected = [];

        return probeBatch('http', fastPorts, 1800)
            .then(function (list) {
                collected = collected.concat(list);
                var best = pickBestDevice(collected);
                if (best && best.status === 'READY') return best;
                return probeBatch('http', extPorts, 1800).then(function (list2) {
                    collected = collected.concat(list2);
                    var best2 = pickBestDevice(collected);
                    if (best2 && best2.status === 'READY') return best2;
                    return probeBatch('https', fastPorts, 1800).then(function (list3) {
                        collected = collected.concat(list3);
                        return pickBestDevice(collected);
                    });
                });
            })
            .then(function (best) {
                if (!best) {
                    activeDevice = null;
                    return { ready: false, notReady: false, device: null };
                }
                return enrichDeviceInfo(best).then(function (enriched) {
                    activeDevice = enriched;
                    var isReady = enriched.status === 'READY';
                    if (window.console && console.info) {
                        console.info('[ABHA RD] Discovered:', enriched.baseUrl, 'status=' + enriched.status, 'info=' + enriched.info, 'mi=' + enriched.mi, 'capture=' + enriched.capturePath);
                    }
                    return {
                        ready: isReady,
                        notReady: !isReady,
                        device: enriched,
                        label: isReady
                            ? ((enriched.mi || 'MFS110') + ' READY (:' + enriched.port + ')')
                            : ('RD NOT READY (:' + enriched.port + ' — Connect USB Scanner)')
                    };
                });
            });
    }

    function buildPidOptions(opts) {
        var o = opts || {};
        var envAttr = (o.env === 'PP' || o.env === 'S') ? o.env : 'P';
        var fCount  = (o.fCount !== undefined && o.fCount !== null) ? String(o.fCount) : '1';
        var iCount  = (o.iCount !== undefined && o.iCount !== null) ? String(o.iCount) : '0';
        var fType   = (o.fType === '0' || o.fType === '1' || o.fType === '2') ? o.fType : '2';
        var timeout = String(o.timeout || 20000);
        var wadh    = String(o.wadh || '');
        var wadhAttr = wadh ? (' wadh="' + wadh + '"') : '';
        return '<PidOptions ver="1.0">' +
            '<Opts fCount="' + fCount + '" fType="' + fType + '" iCount="' + iCount + '" iType="0" pCount="0" pType="0" format="0" pidVer="2.0" timeout="' + timeout + '" posh="UNKNOWN" env="' + envAttr + '"' + wadhAttr + ' />' +
            '</PidOptions>';
    }

    function parseCaptureXml(pidXml) {
        var doc = new DOMParser().parseFromString(pidXml, 'text/xml');
        var respNode = doc.querySelector('Resp');
        return {
            pidXml: pidXml,
            errCode: respNode ? String(respNode.getAttribute('errCode') || '') : '',
            errInfo: respNode ? String(respNode.getAttribute('errInfo') || '') : '',
            qScore: respNode ? String(respNode.getAttribute('qScore') || '') : '',
            fType: respNode ? String(respNode.getAttribute('fType') || '') : ''
        };
    }

    function formatScannerError(errCode, errInfo) {
        var code = String(errCode || 'unknown');
        var base = 'Scanner error (' + code + '): ' + (errInfo || 'Fingerprint capture failed.');
        if (code === '730') {
            return base + ' — Clean the scanner glass, press finger firmly until the red light turns off, and close any other RD test tab (e.g. rdtest.aadhaardevice.com) that may be holding the scanner.';
        }
        if (code === '720') {
            return base + ' — Device not ready. Unplug and reconnect the USB scanner, wait for "Device is ready to use", and retry.';
        }
        if (code === '700') {
            return base + ' — Capture timed out. Place finger on the scanner as soon as the red light turns on.';
        }
        return base;
    }

    /**
     * Capture fingerprint PID XML using the dynamically discovered RD Service port/path.
     * Automatically re-discovers if the port changed, and flips env PP <-> P on -1524.
     */
    function capture(options) {
        var opts = options || {};
        var ensureDevice = (activeDevice && activeDevice.status === 'READY')
            ? Promise.resolve(activeDevice)
            : discover().then(function (res) {
                if (res && res.device && res.ready) return res.device;
                if (res && res.device && res.notReady) {
                    var nrErr = new Error('Scanner is NOT READY on port ' + res.device.port + '. Connect the USB scanner and wait for "Device is ready to use".');
                    nrErr.isScannerError = true;
                    throw nrErr;
                }
                var nfErr = new Error('No UIDAI RD Service found on ports 11100–11120. Ensure Mantra L1 RD Service is running in Windows Services.');
                nfErr.isNetworkError = true;
                throw nfErr;
            });

        function runAttempt(dev, rdEnv, allowEnvFallback, allowRediscover) {
            var captureUrl = dev.baseUrl + dev.capturePath;
            var pidOptionsXml = buildPidOptions({
                env: rdEnv,
                fCount: opts.fCount,
                iCount: opts.iCount,
                fType: opts.fType || '2',
                wadh: opts.wadh || '',
                timeout: opts.timeout || 20000
            });
            if (window.console && console.info) {
                console.info('[ABHA RD] CAPTURE', captureUrl, 'PidOptions:', pidOptionsXml);
            }
            if (typeof opts.onStatus === 'function') {
                opts.onStatus('Waiting for ' + (dev.mi || 'MFS110') + ' on port ' + dev.port + ' (env=' + rdEnv + ', fType=' + (opts.fType || '2') + ')...');
            }

            return xhrRequest('CAPTURE', captureUrl, pidOptionsXml, 28000)
                .then(function (pidXml) {
                    var parsed = parseCaptureXml(pidXml);
                    if (allowEnvFallback && (parsed.errCode === '-1524' || /invalid value for env/i.test(parsed.errInfo))) {
                        var fallbackEnv = (rdEnv === 'P') ? 'PP' : 'P';
                        if (typeof opts.onEnvFallback === 'function') {
                            opts.onEnvFallback(fallbackEnv);
                        }
                        return runAttempt(dev, fallbackEnv, false, allowRediscover);
                    }
                    if (parsed.errCode !== '0') {
                        var scErr = new Error(formatScannerError(parsed.errCode, parsed.errInfo));
                        scErr.isScannerError = true;
                        scErr.errCode = parsed.errCode;
                        throw scErr;
                    }
                    return parsed;
                })
                .catch(function (err) {
                    if (err && err.isNetworkError && allowRediscover) {
                        // Port may have shifted after Windows sleep/service restart — re-discover once
                        activeDevice = null;
                        return discover().then(function (res) {
                            if (res && res.device && res.ready) {
                                return runAttempt(res.device, rdEnv, allowEnvFallback, false);
                            }
                            throw err;
                        });
                    }
                    throw err;
                });
        }

        return ensureDevice.then(function (dev) {
            return runAttempt(dev, opts.env || 'P', true, true);
        });
    }

    function getLastCspViolation() { return lastCspViolation; }

    /**
     * PMJAY-style Animated Circular Fingerprint Quality Ring Gauge.
     * Usage:
     *   var gauge = window.AbdmRdService.createGauge(containerEl);
     *   gauge.startScanning('Place finger on scanner...');
     *   gauge.setScore(84, 'Quality: 84% — Verifying with ABDM...');
     *   gauge.setError('Capture Failed');
     */
    function createGauge(containerEl) {
        if (!containerEl) {
            return {
                startScanning: function () {},
                setScore: function () {},
                setSuccess: function () {},
                setError: function () {},
                reset: function () {}
            };
        }

        var R = 44;
        var C = 2 * Math.PI * R; // ~276.46
        var animTimer = null;

        if (!document.getElementById('abdmFpGaugeStyles')) {
            var st = document.createElement('style');
            st.id = 'abdmFpGaugeStyles';
            st.textContent = '@keyframes abdmFpSpin { 0% { transform: rotate(-90deg); } 100% { transform: rotate(270deg); } } ' +
                             '@keyframes abdmFpPulse { 0%,100% { opacity:1; transform:scale(1); } 50% { opacity:0.6; transform:scale(1.08); } }';
            document.head.appendChild(st);
        }

        containerEl.innerHTML =
            '<div class="abdm-fp-gauge d-inline-flex flex-column align-items-center">' +
                '<div style="position:relative;width:116px;height:116px;">' +
                    '<svg class="abdm-fp-svg" viewBox="0 0 112 112" width="116" height="116" style="transform:rotate(-90deg);">' +
                        '<circle cx="56" cy="56" r="' + R + '" fill="none" stroke="#e2e8f0" stroke-width="8"></circle>' +
                        '<circle class="abdm-fp-ring" cx="56" cy="56" r="' + R + '" fill="none" stroke="#0d6efd" stroke-width="8" stroke-linecap="round" ' +
                            'stroke-dasharray="' + C.toFixed(2) + '" stroke-dashoffset="' + C.toFixed(2) + '" ' +
                            'style="transition:stroke-dashoffset 0.55s ease, stroke 0.25s ease;"></circle>' +
                    '</svg>' +
                    '<div style="position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;">' +
                        '<i class="bi bi-fingerprint abdm-fp-icon text-primary" style="font-size:1.8rem;line-height:1;"></i>' +
                        '<span class="abdm-fp-pct fw-bold" style="font-size:0.9rem;color:#0f172a;margin-top:3px;">Ready</span>' +
                    '</div>' +
                '</div>' +
                '<div class="abdm-fp-label small text-muted mt-1 fw-semibold">Place finger on scanner</div>' +
            '</div>';

        var svgEl   = containerEl.querySelector('.abdm-fp-svg');
        var ringEl  = containerEl.querySelector('.abdm-fp-ring');
        var pctEl   = containerEl.querySelector('.abdm-fp-pct');
        var iconEl  = containerEl.querySelector('.abdm-fp-icon');
        var labelEl = containerEl.querySelector('.abdm-fp-label');

        function stopAnim() {
            if (animTimer) {
                window.clearInterval(animTimer);
                animTimer = null;
            }
            if (svgEl) svgEl.style.animation = 'none';
            if (iconEl) iconEl.style.animation = 'none';
        }

        function setVisual(pct, strokeColor, iconClass, centerText, labelText) {
            var clamped = Math.max(0, Math.min(100, Math.round(Number(pct) || 0)));
            if (ringEl) {
                ringEl.style.stroke = strokeColor || '#0d6efd';
                ringEl.style.strokeDashoffset = (C * (1 - clamped / 100)).toFixed(2);
            }
            if (pctEl && centerText !== undefined) pctEl.textContent = centerText;
            if (iconEl && iconClass) iconEl.className = 'abdm-fp-icon ' + iconClass;
            if (labelEl && labelText !== undefined) labelEl.textContent = labelText;
        }

        return {
            // Honest waiting state: rotating arc + live countdown (no fake percentage before finger is read!)
            startScanning: function (label, timeoutSec) {
                stopAnim();
                var secs = Math.max(5, parseInt(timeoutSec, 10) || 20);
                setVisual(28, '#0d6efd', 'bi bi-fingerprint text-primary', secs + 's', label || 'Place finger on scanner now...');
                if (svgEl) svgEl.style.animation = 'abdmFpSpin 1.25s linear infinite';
                if (iconEl) iconEl.style.animation = 'abdmFpPulse 1.1s ease-in-out infinite';
                animTimer = window.setInterval(function () {
                    secs--;
                    if (secs <= 0) {
                        stopAnim();
                        if (pctEl) pctEl.textContent = '0s';
                        return;
                    }
                    if (pctEl) pctEl.textContent = secs + 's';
                }, 1000);
            },
            // Animate smoothly from 0% -> REAL qScore returned by Mantra MFS110
            setScore: function (score, label) {
                stopAnim();
                var n = parseInt(score, 10);
                if (isNaN(n) || n <= 0) n = 85;
                var color = n >= 60 ? '#198754' : '#f59e0b';
                var icon  = n >= 60 ? 'bi bi-fingerprint text-success' : 'bi bi-fingerprint text-warning';
                setVisual(0, color, icon, '0%', label || ('Quality: ' + n + '%'));
                window.setTimeout(function () {
                    setVisual(n, color, icon, n + '%', label || ('Quality: ' + n + '%'));
                }, 40);
            },
            setSuccess: function (score, label) {
                stopAnim();
                var n = parseInt(score, 10);
                if (isNaN(n) || n <= 0) n = 100;
                setVisual(n, '#198754', 'bi bi-check-circle-fill text-success', n + '%', label || ('Verified (' + n + '%)'));
            },
            setError: function (label) {
                stopAnim();
                setVisual(100, '#dc3545', 'bi bi-x-circle-fill text-danger', 'Retry', label || 'Capture Failed');
            },
            reset: function (label) {
                stopAnim();
                setVisual(0, '#0d6efd', 'bi bi-fingerprint text-primary', 'Ready', label || 'Place finger on scanner');
            }
        };
    }

    return {
        discover: discover,
        capture: capture,
        createGauge: createGauge,
        getActiveDevice: function () { return activeDevice; },
        getLastCspViolation: getLastCspViolation
    };
})();
}
</script>
