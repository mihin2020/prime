import {
    Accessibility, AlarmClock, Anchor, ArrowRight, Award, Baby, Badge, BadgeCheck, Banknote, BookOpen, Bookmark, Brain, Briefcase, Building2, Calculator, Calendar, CalendarCheck, CalendarClock,
    Camera, ChartColumn, ChartNoAxesColumn, Check, ChevronRight, ChevronsRight, CircleCheck, CircleHelp, ClipboardCheck, ClipboardList, Clock, Code, Coins, Columns2, Compass, CreditCard,
    Download, ExternalLink, Eye, FileText, Flag, Folder, GalleryHorizontal, Gift, GitCommitVertical, Globe, GraduationCap, Hand, Handshake, Heading, Headphones, Heart, HeartPulse, House, IdCard,
    Image, Images, Info, Key, Landmark, Laptop, Layers, LayoutGrid, LayoutTemplate, Leaf, Library, Lightbulb, Link, ListChecks, ListOrdered, Lock, Mail, Map, MapPin, Megaphone, Menu, MessageCircle,
    MessagesSquare, Mic, Minus, Monitor, MousePointerClick, MoveVertical, Music, Newspaper, PanelTop, PanelsTopLeft, Pencil, Phone, PiggyBank, PlayCircle, Plus, Presentation, Quote,
    RectangleEllipsis, Rocket, Scale, School, Search, Send, Settings, Share2, Shield, ShieldCheck, ShoppingCart, Smartphone, Smile, Sparkles, Sprout, Square, Star, Stethoscope, Sun, Table, Tag,
    Target, ThumbsUp, Timer, TrendingUp, Trophy, Truck, Type, Umbrella, User, UserCheck, Users, Video, Wallet, Wrench, Zap,
} from 'lucide-vue-next';
import type { Component } from 'vue';

/** Icônes proposées dans l'éditeur et affichées par les blocs. */
const list: Record<string, Component> = {
    Accessibility, AlarmClock, Anchor, ArrowRight, Award, Baby, Badge, BadgeCheck, Banknote, BookOpen, Bookmark, Brain, Briefcase, Building: Building2, Calculator, Calendar, CalendarCheck, CalendarClock,
    Camera, ChartColumn, ChartNoAxesColumn, Check, ChevronRight, ChevronsRight, CircleCheck, CircleHelp, ClipboardCheck, ClipboardList, Clock, Code, Coins, 'Columns-2': Columns2, Compass, CreditCard,
    Download, ExternalLink, Eye, FileText, Flag, Folder, GalleryHorizontal, Gift, GitCommitVertical, Globe, GraduationCap, Hand, Handshake, Heading, Headphones, Heart, HeartPulse, House, IdCard,
    Image, Images, Info, Key, Landmark, Laptop, Layers, LayoutGrid, LayoutTemplate, Leaf, Library, Lightbulb, Link, ListChecks, ListOrdered, Lock, Mail, Map, MapPin, Megaphone, Menu, MessageCircle,
    MessagesSquare, Mic, Minus, Monitor, MousePointerClick, MoveVertical, Music, Newspaper, PanelTop, PanelsTopLeft, Pencil, Phone, PiggyBank, PlayCircle, Plus, Presentation, Quote,
    RectangleEllipsis, Rocket, Scale, School, Search, Send, Settings, 'Share-2': Share2, Shield, ShieldCheck, ShoppingCart, Smartphone, Smile, Sparkles, Sprout, Square, Star, Stethoscope, Sun, Table, Tag,
    Target, ThumbsUp, Timer, TrendingUp, Trophy, Truck, Type, Umbrella, User, UserCheck, Users, Video, Wallet, Wrench, Zap,
};
/** Clés au format « message-circle ». */
export const ICONS: Record<string, Component> = Object.fromEntries(Object.entries(list).map(([k, v]) => [k.replace(/([a-z])([A-Z])/g, '$1-$2').toLowerCase(), v]));
