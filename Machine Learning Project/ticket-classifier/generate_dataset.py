"""
Step 1: build the demo dataset of labeled maintenance requests.

NEST.PH has no real ticket history yet, so we make realistic examples:
each category has a list of real-sounding problems (English, Tagalog and
Taglish), and we wrap them in the ways tenants actually write
("Hi admin, ...", "... pakicheck po"). The category is the label the
model learns to predict.

Run:   .venv\\Scripts\\python generate_dataset.py
Makes: data/tickets.csv   (one row per example request)
"""

import csv
import random
from pathlib import Path

random.seed(42)  # same "random" dataset every run, so results can be repeated

PER_CATEGORY = 45  # hand-written-problem examples per category (plus COMBOS below)

# (title, description) pairs per category. Titles are short like the form's
# Subject field; descriptions are what the tenant writes in Details.
PROBLEMS = {
    "billing_payment_concern": [
        ("Payment not reflected", "I paid my rent through GCash yesterday but it still shows unpaid"),
        ("Double charge", "I was charged twice for this month's electricity bill"),
        ("Wrong amount on bill", "the amount on my bill is higher than what we agreed on"),
        ("Rejected payment", "bakit po na-reject yung payment ko, nagbayad naman po ako"),
        ("Late fee question", "may late fee po ako kahit on time naman ako nagbayad"),
        ("Need official receipt", "can I get an official receipt for my deposit payment"),
        ("Electric bill too high", "ang laki po ng singil sa kuryente ngayong buwan, pa-explain po"),
        ("Balance question", "magkano pa po ang balance ko for this month"),
        ("Advance payment", "I want to pay two months in advance, how do I do that"),
        ("Water bill computation", "paano po kinompute yung water bill namin sa room"),
        ("Refund of deposit", "kailan po marerefund yung security deposit ko"),
        ("GCash reference number", "na-upload ko na po yung screenshot pero hindi pa rin confirmed"),
        ("Penalty on my account", "there is a penalty charge on my account that I don't understand"),
        ("Partial payment", "pwede po ba partial payment muna this month, short lang po"),
    ],
    "electrical_issue": [
        ("Outlet not working", "the outlet beside my bed has no power"),
        ("Sparking outlet", "the outlet sparked when I plugged in my charger"),
        ("Light bulb busted", "pundido po yung ilaw sa kwarto namin"),
        ("Breaker keeps tripping", "the circuit breaker trips every time we use the rice cooker"),
        ("Flickering lights", "the lights in our room keep flickering at night"),
        ("No power in room", "walang kuryente sa room namin pero may kuryente sa iba"),
        ("Hot outlet", "mainit po yung saksakan kahit walang nakasaksak"),
        ("Loose wiring", "may nakalawit na wire malapit sa switch ng ilaw"),
        ("Switch not working", "the light switch in the hallway does nothing"),
        ("Extension cord melted", "natunaw po yung extension cord na binigay sa room"),
        ("Ceiling fan wiring", "the ceiling fan stopped and the switch makes a buzzing sound"),
        ("Brownout in our floor", "brownout po sa buong second floor, yung ibang floor meron"),
        ("Socket burned smell", "may amoy sunog sa saksakan malapit sa study table"),
        ("Exposed wires", "there are exposed wires near the bathroom light"),
    ],
    "plumbing_water_emergency": [
        ("Clogged toilet", "barado po yung inidoro sa CR namin"),
        ("No water", "walang tubig sa CR since this morning"),
        ("Leaking faucet", "the faucet in the bathroom keeps dripping"),
        ("Burst pipe", "pumutok yung tubo sa tabi ng CR, bumabaha na"),
        ("Low water pressure", "mahina po ang tulo ng tubig sa shower tuwing umaga"),
        ("Clogged sink", "the kitchen sink is clogged and water won't drain"),
        ("Flush not working", "the toilet flush is broken, it does not refill"),
        ("Leaking pipe under sink", "may tagas sa tubo sa ilalim ng lababo"),
        ("Shower head broken", "the shower head is broken and sprays everywhere"),
        ("Floor drain backing up", "umaapaw po yung floor drain sa banyo"),
        ("Water is dirty", "brown po yung lumalabas na tubig sa gripo"),
        ("Bathroom flooding", "the bathroom floor is flooding from the toilet"),
        ("Water heater not working", "walang mainit na tubig sa shower, yung heater ayaw gumana"),
        ("Smelly drain", "the drain smells like sewage"),
    ],
    "security_concern": [
        ("Broken door lock", "hindi po nagla-lock nang maayos ang pinto ng room"),
        ("Lost key", "nawala ko po yung susi ng kwarto, pa-duplicate po"),
        ("Main gate left open", "the main gate was left open all night"),
        ("Stranger in building", "may hindi kilalang tao na pumasok sa building kagabi"),
        ("Missing belongings", "my laptop went missing from my locker"),
        ("CCTV not working", "the CCTV in the hallway seems to be off"),
        ("Guard not at post", "walang guard sa entrance kagabi mga 11 PM"),
        ("Locker cannot lock", "my locker lock is broken, I can't secure my things"),
        ("Someone tried our door", "may nagtry buksan yung pinto namin around 2 AM"),
        ("Window latch broken", "the window latch is broken, anyone can open it from outside"),
        ("Stolen package", "nawala po yung parcel ko sa front desk"),
        ("Visitors without logbook", "may mga bisita na hindi nag-log in sa guard"),
        ("Gate access card", "my access card for the gate stopped working"),
        ("Suspicious person outside", "there is a suspicious man waiting outside the gate every night"),
    ],
    "structural_damage": [
        ("Ceiling leak", "may tumutulo po sa kisame tuwing malakas ang ulan"),
        ("Crack in wall", "there is a big crack forming on our bedroom wall"),
        ("Damaged floor tiles", "the floor tiles near the door are cracked and lifting"),
        ("Ceiling is sagging", "lumulubog na po yung kisame sa may sulok ng room"),
        ("Roof leak", "the roof leaks into the hallway when it rains"),
        ("Water stain on ceiling", "may mantsa ng tubig at amag sa kisame"),
        ("Stairs damaged", "sira na po yung isang baitang ng hagdan sa 2nd floor"),
        ("Wall paint peeling with moisture", "the wall is wet and the paint is bubbling and peeling"),
        ("Window frame rotting", "bulok na yung kahoy ng frame ng bintana"),
        ("Hole in ceiling", "there is a hole in the ceiling board above my bed"),
        ("Balcony railing loose", "maluwag na po yung railing sa balcony"),
        ("Cracked window glass", "the window glass in our room is cracked"),
        ("Floor is uneven", "lubog na po yung sahig malapit sa CR"),
        ("Termites in wall", "may anay po sa dingding at sa pintuan"),
    ],
    "safety_security": [
        ("Fall hazard on stairs", "the stairs are slippery and there is no handrail on one side"),
        ("Dark hallway", "sobrang dilim sa hallway sa gabi, delikado maglakad"),
        ("Unsafe walkway", "may nakaharang na gamit sa daanan papunta sa exit"),
        ("First aid kit empty", "the first aid kit on our floor is empty"),
        ("Emergency light not working", "hindi gumagana yung emergency light sa hagdan"),
        ("Slippery floor", "laging basa at madulas yung sahig sa labas ng CR"),
        ("Stray dogs near gate", "there are aggressive stray dogs near the gate at night"),
        ("Blocked emergency exit", "the emergency exit door is blocked by boxes"),
        ("Harassment outside building", "may nambabastos sa labas ng boarding house tuwing gabi"),
        ("Broken glass in common area", "there is broken glass on the floor of the lounge"),
        ("No evacuation map", "walang evacuation plan na nakapaskil sa floor namin"),
        ("Unsafe rooftop access", "the rooftop door is unlocked and there is no railing"),
        ("Injury in common area", "nadulas po ako sa hagdan, kailangan po ng anti-slip"),
        ("Dangerous loose cabinet", "the wall cabinet in the kitchen might fall on someone"),
    ],
    "fire_safety_hazard": [
        ("Smoke in hallway", "may usok sa hallway, parang may nasusunog"),
        ("Fire extinguisher expired", "the fire extinguisher on our floor is already expired"),
        ("Smoke detector beeping", "the smoke detector keeps beeping, battery might be low"),
        ("Burning smell", "there is a strong burning smell coming from the kitchen"),
        ("Someone cooking in room", "may nagluluto gamit ang butane stove sa loob ng kwarto"),
        ("Gas leak smell", "amoy gas po sa kusina, baka may leak"),
        ("Fire alarm not working", "the fire alarm did not ring during the drill"),
        ("Candles left burning", "my roommate leaves candles burning when we sleep"),
        ("Overloaded outlet", "sobrang daming nakasaksak sa isang outlet, baka magliyab"),
        ("No fire extinguisher", "walang fire extinguisher sa 3rd floor"),
        ("Smoking inside room", "someone is smoking inside the room, cigarette butts everywhere"),
        ("LPG tank leaking", "the LPG tank in the kitchen is hissing"),
        ("Fire exit locked", "naka-padlock po yung fire exit sa likod"),
        ("Flames from stove", "nagkaapoy po yung kalan sa common kitchen"),
    ],
    "maintenance_repairs": [
        ("Aircon not cooling", "the aircon blows air but it is not cold anymore"),
        ("Broken cabinet door", "sira po yung pinto ng cabinet ko, natanggal yung bisagra"),
        ("Bed frame broken", "the bed frame is broken and the mattress is sagging"),
        ("Door hinge squeaky", "maingay at maluwag yung bisagra ng pinto"),
        ("Electric fan broken", "the electric fan in our room stopped working"),
        ("Aircon leaking water", "tumutulo po yung tubig sa aircon"),
        ("Chair is broken", "the study chair in our room has a broken leg"),
        ("Curtain rod fell", "nahulog po yung kurtina at yung rod"),
        ("Drawer stuck", "my drawer is stuck and won't open"),
        ("Need repainting", "the walls of our room need repainting"),
        ("Mattress replacement", "pakipalitan po yung kutson, lubog na sa gitna"),
        ("Window won't close", "the sliding window is hard to close and gets stuck"),
        ("Aircon remote missing", "sira yung remote ng aircon, hindi ma-adjust"),
        ("Pest control request", "may ipis at daga po sa kwarto, pa-spray po"),
    ],
    "facilities_amenities": [
        ("WiFi keeps disconnecting", "the WiFi on the 2nd floor drops every few minutes"),
        ("Slow internet", "sobrang bagal ng internet, hindi maka-attend ng online class"),
        ("Washing machine broken", "the washing machine in the laundry area won't spin"),
        ("Kitchen ref is full", "puno na po yung ref sa common kitchen, pakilinis"),
        ("Water dispenser empty", "walang laman yung water dispenser sa lobby"),
        ("Study area lights", "can the study area stay open until midnight"),
        ("Microwave not working", "the microwave in the pantry does not heat"),
        ("Laundry area schedule", "paano po yung schedule ng paggamit ng washing machine"),
        ("Gym equipment broken", "the treadmill in the gym is broken"),
        ("Need more drying racks", "kulang po yung sampayan sa rooftop"),
        ("WiFi password", "what is the new WiFi password for the 3rd floor"),
        ("Garbage not collected", "hindi pa nakukuha yung basura sa common area"),
        ("Lobby TV not working", "the TV in the lounge has no signal"),
        ("Common CR dirty", "marumi po yung common CR, pa-schedule po ng cleaning"),
    ],
    "administrative_leasing_concern": [
        ("Contract renewal", "I would like to renew my contract for another six months"),
        ("Moving out notice", "magbibigay na po ako ng notice, aalis na po ako next month"),
        ("Room transfer request", "can I transfer to a room with fewer bedspacers"),
        ("Wrong name on contract", "mali po yung spelling ng pangalan ko sa kontrata"),
        ("Copy of contract", "can I get a copy of my lease agreement"),
        ("Overnight guest permission", "pwede po bang mag-overnight yung kapatid ko this weekend"),
        ("Early termination", "I need to end my contract early because of work, what are the terms"),
        ("Update emergency contact", "papalitan ko po yung emergency contact ko"),
        ("House rules clarification", "what time is the curfew on weekends"),
        ("Change of bed", "pwede po ba lumipat sa lower bunk"),
        ("Certificate of residency", "I need a certificate that I am staying here for my school"),
        ("Extend stay", "mag-e-extend po ako ng isang buwan pa"),
        ("Rent increase notice", "is the rent increasing next year"),
        ("Pet policy", "pwede po ba mag-alaga ng pusa sa room"),
    ],
    "account_access_issue": [
        ("Cannot log in", "I can't log in to my NEST account, it says wrong password"),
        ("Forgot password", "nakalimutan ko po yung password ko sa app"),
        ("Reset link not received", "I did not receive the password reset email"),
        ("Account locked", "na-lock po yung account ko after ilang tries"),
        ("Change email", "I want to change the email on my account"),
        ("App error on login", "the app shows an error page every time I sign in"),
        ("Cannot upload receipt", "hindi ma-upload yung screenshot ng payment sa portal"),
        ("Page not loading", "the dashboard page keeps loading and never opens"),
        ("Wrong room on my account", "ibang room po yung nakalagay sa profile ko"),
        ("Verification code", "hindi dumarating yung verification code sa email ko"),
        ("Logged out automatically", "I keep getting logged out of the tenant portal"),
        ("Two accounts", "may dalawa po akong account, pa-merge po"),
        ("Notifications not showing", "I don't get notifications on my account anymore"),
        ("Profile photo upload", "ayaw mag-upload ng profile picture ko sa account"),
    ],
    "noise_roommate_concern": [
        ("Noisy neighbors", "may maingay po sa kabilang room past midnight"),
        ("Roommate plays loud music", "my roommate plays loud music while I'm studying"),
        ("Roommate uses my things", "ginagamit ng roommate ko yung gamit ko nang walang paalam"),
        ("Loud videoke", "may nagvivideoke sa baba hanggang 1 AM"),
        ("Roommate brings visitors", "my roommate keeps bringing friends late at night"),
        ("Snoring roommate", "sobrang lakas humilik ng kasama ko sa kwarto"),
        ("Roommate not cleaning", "hindi naglilinis yung roommate ko, ang kalat ng room"),
        ("Phone calls at night", "my roommate takes loud phone calls at 2 AM"),
        ("Conflict with roommate", "nag-away po kami ng roommate ko, pwede po ba kausapin kami"),
        ("Noise from hallway", "people keep shouting in the hallway during quiet hours"),
        ("Roommate lights on", "my roommate keeps the lights on all night"),
        ("Barking dog next door", "may aso sa kabilang unit na tahol nang tahol"),
        ("Party in other room", "there is a party in room 305 and it's very noisy"),
        ("Roommate smells", "hindi naliligo yung kasama ko sa kwarto, amoy na po"),
    ],
    "suggestion_feedback": [
        ("Bigger study table", "sana may mas malaking study table sa lobby"),
        ("Suggestion for gym", "it would be nice to have a small gym area"),
        ("Thank you to staff", "salamat po kay kuya guard, sobrang bait at helpful"),
        ("More plants", "suggestion lang po, lagyan ng plants yung rooftop"),
        ("Bike parking", "can we have a bike rack near the gate"),
        ("Feedback on cleaning", "the cleaning staff did a great job this week"),
        ("Water refilling station", "sana may water refilling station sa bawat floor"),
        ("Event idea", "how about a movie night for tenants once a month"),
        ("Improve the app", "it would help if the app showed my due date on the home page"),
        ("Recycling bins", "suggest ko po maglagay ng recycling bins"),
        ("Compliment", "very happy with the place, thank you for the quick repairs"),
        ("Longer kitchen hours", "sana po open ang kitchen hanggang 11 PM"),
        ("More outlets in study area", "suggestion: add more outlets in the study area for laptops"),
        ("Survey idea", "maybe do a monthly survey so tenants can give feedback"),
    ],
}

# More variety: for each category, things that can go wrong and what can
# happen to them, in English and Tagalog. Every thing x issue pair is a new
# problem, so the model learns the category's vocabulary instead of just
# memorizing the 14 sentences above.
#   category: ([en things], [en issues], [tl things], [tl issues])
COMBOS = {
    "billing_payment_concern": (
        ["my rent payment", "my GCash payment", "my electricity bill", "my water bill", "my deposit", "my invoice"],
        ["is not showing as paid", "was charged twice", "has the wrong amount", "was rejected", "has an extra penalty", "needs an official receipt"],
        ["bayad ko sa renta", "GCash payment ko", "bill ko sa kuryente", "singil sa tubig", "deposit ko", "resibo ko"],
        ["hindi pa po na-confirm", "doble po ang singil", "mali po ang halaga", "na-reject po", "may dagdag na multa", "wala pa pong official receipt"],
    ),
    "electrical_issue": (
        ["outlet", "light", "light switch", "circuit breaker", "socket near my bed", "wiring in the ceiling"],
        ["has no power", "is sparking", "keeps flickering", "keeps tripping", "is overheating", "is buzzing"],
        ["saksakan", "ilaw", "switch ng ilaw", "breaker", "outlet sa tabi ng kama", "wire sa kisame"],
        ["walang kuryente", "nag-spark po", "kumukurap-kurap", "laging nagti-trip", "sobrang init", "may naririnig na ugong"],
    ),
    "plumbing_water_emergency": (
        ["toilet", "faucet", "sink", "shower", "pipe under the sink", "floor drain"],
        ["is leaking", "is clogged", "has no water", "is overflowing", "has very low pressure", "smells bad"],
        ["inidoro", "gripo", "lababo", "shower", "tubo sa ilalim ng lababo", "drain sa banyo"],
        ["tumutulo", "barado", "walang tubig", "umaapaw", "sobrang hina ng tubig", "mabaho"],
    ),
    "security_concern": (
        ["door lock", "main gate", "my locker", "window latch", "CCTV camera", "gate access card"],
        ["is broken and won't lock", "was left open overnight", "was forced open", "can be opened from outside", "is not working", "was stolen"],
        ["lock ng pinto", "main gate", "locker ko", "kandado ng bintana", "CCTV", "access card ko"],
        ["sira at ayaw mag-lock", "naiwang bukas buong gabi", "may nagtangkang buksan", "nabubuksan mula sa labas", "hindi gumagana", "nanakaw"],
    ),
    "structural_damage": (
        ["ceiling", "wall", "floor tiles", "roof", "stairs", "window frame"],
        ["has a big crack", "is leaking when it rains", "is sagging", "has water damage and mold", "is breaking apart", "has termites"],
        ["kisame", "dingding", "tiles sa sahig", "bubong", "hagdan", "frame ng bintana"],
        ["may malaking bitak", "tumutulo tuwing umuulan", "lumulubog na", "may amag at basa", "nagkakasira na", "may anay"],
    ),
    "safety_security": (
        ["hallway", "staircase", "emergency exit", "common area floor", "rooftop", "walkway outside"],
        ["is too dark at night", "is slippery and someone fell", "is blocked by boxes", "has broken glass on it", "has no railing", "is unsafe to walk on"],
        ["hallway", "hagdan", "emergency exit", "sahig sa common area", "rooftop", "daanan sa labas"],
        ["sobrang dilim sa gabi", "madulas at may nadulas na", "may nakaharang", "may basag na bubog", "walang railing", "delikado daanan"],
    ),
    "fire_safety_hazard": (
        ["kitchen", "fire extinguisher", "smoke detector", "fire alarm", "LPG tank", "fire exit"],
        ["has a burning smell and smoke", "is expired", "keeps beeping", "did not go off", "is leaking gas", "is locked with a padlock"],
        ["kusina", "fire extinguisher", "smoke detector", "fire alarm", "tangke ng LPG", "fire exit"],
        ["may amoy sunog at usok", "expired na", "tunog nang tunog", "hindi tumunog", "may singaw ng gas", "naka-padlock"],
    ),
    "maintenance_repairs": (
        ["aircon", "electric fan", "bed frame", "cabinet door", "study chair", "curtain rod"],
        ["is not working", "is broken", "needs repair", "is making a loud noise", "fell off", "needs to be replaced"],
        ["aircon", "electric fan", "kama", "pinto ng cabinet", "upuan", "kurtina"],
        ["ayaw gumana", "sira na", "kailangan ayusin", "maingay na", "natanggal", "kailangan palitan"],
    ),
    "facilities_amenities": (
        ["WiFi", "washing machine", "common kitchen ref", "water dispenser", "lounge TV", "study area"],
        ["is very slow", "is not working", "is always full", "is empty", "has no signal", "closes too early"],
        ["WiFi", "washing machine", "ref sa kusina", "water dispenser", "TV sa lounge", "study area"],
        ["sobrang bagal", "hindi gumagana", "laging puno", "walang laman", "walang signal", "maagang nagsasara"],
    ),
    "administrative_leasing_concern": (
        ["contract", "lease agreement", "room assignment", "move-out date", "curfew rule", "guest policy"],
        ["needs to be renewed", "has my name misspelled", "needs to be changed", "needs to be moved earlier", "needs clarification", "I want to ask about"],
        ["kontrata", "lease", "room assignment", "move-out date", "curfew", "patakaran sa bisita"],
        ["gusto ko po i-renew", "mali ang pangalan ko", "gusto ko po palitan", "gusto ko po iusog", "pakilinaw po", "may tanong po ako tungkol"],
    ),
    "account_access_issue": (
        ["account", "password", "tenant portal", "reset email", "verification code", "app login"],
        ["is locked", "is not working", "keeps showing an error", "never arrived", "is not being sent", "keeps logging me out"],
        ["account ko", "password ko", "portal", "reset email", "verification code", "login sa app"],
        ["na-lock po", "ayaw gumana", "laging may error", "hindi dumating", "hindi napapadala", "lagi akong nalo-logout"],
    ),
    "noise_roommate_concern": (
        ["my roommate", "the room next door", "the tenants upstairs", "my bunkmate", "the people in the hallway", "the group in the lounge"],
        ["is very noisy at night", "plays loud music", "uses my things without asking", "brings visitors late at night", "shouts during quiet hours", "keeps the lights on all night"],
        ["roommate ko", "kabilang kwarto", "nasa taas na kwarto", "kasama ko sa double deck", "mga tao sa hallway", "grupo sa lounge"],
        ["sobrang ingay sa gabi", "malakas magpatugtog", "ginagamit gamit ko nang walang paalam", "nagdadala ng bisita sa gabi", "sumisigaw kahit quiet hours", "bukas ilaw buong gabi"],
    ),
    "suggestion_feedback": (
        ["study area", "rooftop", "lobby", "the app", "the kitchen", "the laundry area"],
        ["could use more tables", "would be nicer with plants", "should have a bike rack", "should show my due date", "should stay open longer", "should have a schedule board"],
        ["study area", "rooftop", "lobby", "app", "kusina", "laundry area"],
        ["sana may dagdag na mesa", "sana may halaman", "sana may lagayan ng bike", "sana makita ang due date", "sana bukas nang mas matagal", "sana may schedule board"],
    ),
}

COMBOS_PER_CATEGORY = 40  # extra varied examples per category


def combo_rows(category):
    en_things, en_issues, tl_things, tl_issues = COMBOS[category]
    pairs = []
    for i, thing in enumerate(en_things):
        for j, issue in enumerate(en_issues):
            pairs.append((thing, random.choice(["the {t} {i}", "our {t} {i}", "{t} {i}"]).format(t=thing, i=issue), f"en-{i}-{j}"))
    for i, thing in enumerate(tl_things):
        for j, issue in enumerate(tl_issues):
            pairs.append((thing, random.choice(["{i} po yung {t}", "yung {t} namin {i}", "{t}, {i}"]).format(t=thing, i=issue), f"tl-{i}-{j}"))
    random.shuffle(pairs)
    return [make_row(category, thing[0].upper() + thing[1:], problem.replace("our my", "my").replace("the my", "my").replace("the the", "the"), f"{category}-{pid}")
            for thing, problem, pid in pairs[:COMBOS_PER_CATEGORY]]


# Ways tenants start and end a message. {p} is the problem description.
FRAMES = [
    "{p}.",
    "{p} po.",
    "Hi admin, {p}.",
    "Hello po, {p}. Thank you.",
    "Good morning, {p}. Pakicheck po.",
    "Good evening po. {p}. Salamat!",
    "Hi, just reporting that {p}.",
    "Admin, {p}, pa-help naman po.",
    "{p}. Kailan po pwede maayos?",
    "{p} since yesterday.",
    "Hi po, {p} kanina pa.",
    "Ma'am/Sir, {p}. Sana maayos agad.",
    "Room {room} here. {p}.",
    "Hello! {p}. Please advise.",
    "Pa-report lang po, {p}.",
]


def make_row(category, title, problem, problem_id):
    frame = random.choice(FRAMES)
    room = random.choice(["101", "102", "201", "204", "305", "3B", "2A"])
    description = frame.format(p=problem, room=room)
    # Capitalize the first letter like a person typing normally.
    description = description[0].upper() + description[1:]
    # Sometimes tenants leave the subject short or vague.
    if random.random() < 0.15:
        title = random.choice(["Concern", "Request", "Help po", "Report", "Issue"])
    return {"title": title, "description": description, "category": category, "problem_id": problem_id}


def main():
    rows = []
    for category, problems in PROBLEMS.items():
        for i in range(PER_CATEGORY):
            j = i % len(problems)  # use every problem, then repeat it with new wording
            title, problem = problems[j]
            rows.append(make_row(category, title, problem, f"{category}-{j}"))
        rows.extend(combo_rows(category))

    random.shuffle(rows)
    out = Path(__file__).parent / "data" / "tickets.csv"
    out.parent.mkdir(exist_ok=True)
    with out.open("w", newline="", encoding="utf-8") as f:
        writer = csv.DictWriter(f, fieldnames=["title", "description", "category", "problem_id"])
        writer.writeheader()
        writer.writerows(rows)

    print(f"Wrote {len(rows)} examples across {len(PROBLEMS)} categories to {out}")


if __name__ == "__main__":
    main()
